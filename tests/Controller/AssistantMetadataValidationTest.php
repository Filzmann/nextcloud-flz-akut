<?php

declare(strict_types=1);

namespace OCP\AppFramework
{
    class Controller {}
}

namespace OCP\AppFramework\Http
{
    final class DataResponse
    {
        public function __construct(public array $data, public int $status = 200) {}
    }
}

namespace OCP\Config
{
    interface IUserConfig
    {
        public function getValueString(string $userId, string $appName, string $key, string $default = ''): string;
        public function setValueString(string $userId, string $appName, string $key, string $value): void;
    }
}

namespace OCA\FlzAkut\Service
{
    // Only the metadata validation/write boundary is exercised here; rights have separate tests.
    final class AccessService
    {
        public bool $allowed = true;
        public function bureauKeys(string $capability): array { return $this->allowed ? ['north'] : []; }
        public function assertBureau(string $capability, string $bureau): void
        {
            if (!$this->allowed || $bureau !== 'north') throw new \DomainException('Verweigert');
        }
    }

    final class PlanerCatalogGateway
    {
        public function teams(array $bureauKeys): array
        {
            return ['teams' => [['bureauKey' => 'north', 'assistants' => [['uid' => 'synthetic-assistant']]]]];
        }
    }
}

namespace
{
    require_once dirname(__DIR__) . '/bootstrap.php';

    $config = new class implements \OCP\Config\IUserConfig
    {
        public array $store = [];
        public int $writes = 0;
        public function getValueString(string $userId, string $appName, string $key, string $default = ''): string
        {
            return $this->store[$userId][$key] ?? $default;
        }
        public function setValueString(string $userId, string $appName, string $key, string $value): void
        {
            $this->writes++;
            $this->store[$userId][$key] = $value;
        }
    };
    $service = new \OCA\FlzAkut\Service\AssistantInfoService($config);
    $service->saveInfo('synthetic-assistant', ['nacht'], 'Vorhanden');
    $service->saveComment('synthetic-assistant', 'Vorhandener Kommentar');
    $class = new ReflectionClass(\OCA\FlzAkut\Controller\ShiftController::class);
    $controller = $class->newInstanceWithoutConstructor();
    $access = new \OCA\FlzAkut\Service\AccessService();
    $class->getProperty('access')->setValue($controller, $access);
    $class->getProperty('catalog')->setValue($controller, new \OCA\FlzAkut\Service\PlanerCatalogGateway());
    $class->getProperty('assistantInfo')->setValue($controller, $service);
    $class->getProperty('l10n')->setValue($controller, new \OCA\FlzAkut\Tests\Support\FakeL10N());

    $before = $config->store;
    $response = $controller->saveAssistantMeta('synthetic-assistant', '["tag"]', 'Geändert', "\xC3");
    if ($response->status !== 400 || $config->store !== $before)
    {
        throw new RuntimeException('Ungültiger Kommentar muss kombinierte Metadaten ohne Teiländerung ablehnen.');
    }
    $response = $controller->saveAssistantMeta('synthetic-assistant', '["tag"]', "\xC3", 'Geändert');
    if ($response->status !== 400 || $config->store !== $before)
    {
        throw new RuntimeException('Ungültige Notiz muss kombinierte Metadaten ohne Teiländerung ablehnen.');
    }
    $writesBefore = $config->writes;
    $response = $controller->saveAssistantMeta('synthetic-assistant', '["tag"]', 'Geändert', 'Neuer Kommentar');
    if ($response->status !== 400 || $config->store !== $before || $config->writes !== $writesBefore)
    {
        throw new RuntimeException('Kombinierte Info- und Kommentaränderungen müssen vor jedem Schreiben abgelehnt werden.');
    }
    $response = $controller->saveAssistantMeta('synthetic-assistant', note: 'Geändert', comment: '');
    if ($response->status !== 400 || $config->store !== $before || $config->writes !== $writesBefore)
    {
        throw new RuntimeException('Auch eine Notiz mit leerem Kommentar darf keinen kombinierten Schreibbefehl bilden.');
    }
    $writesBefore = $config->writes;
    $response = $controller->saveAssistantMeta('synthetic-assistant', '["tag"]', 'Geändert');
    if ($response->status !== 200 || $service->info('synthetic-assistant') !== ['tags' => ['tag'], 'note' => 'Geändert'] || $service->comment('synthetic-assistant') !== 'Vorhandener Kommentar' || $config->writes !== $writesBefore + 1)
    {
        throw new RuntimeException('Eine Infoänderung muss mit einem Schreibzugriff den Kommentar erhalten.');
    }
    $writesBefore = $config->writes;
    $response = $controller->saveAssistantMeta('synthetic-assistant', comment: 'Neuer Kommentar');
    if ($response->status !== 200 || $service->info('synthetic-assistant') !== ['tags' => ['tag'], 'note' => 'Geändert'] || $service->comment('synthetic-assistant') !== 'Neuer Kommentar' || $config->writes !== $writesBefore + 1)
    {
        throw new RuntimeException('Eine Kommentaränderung muss mit einem Schreibzugriff die Info erhalten.');
    }
    $before = $config->store;
    $access->allowed = false;
    $response = $controller->saveAssistantMeta('synthetic-assistant', '["nacht"]', 'Verweigert', 'Verweigert');
    if ($response->status !== 403 || $config->store !== $before)
    {
        throw new RuntimeException('Verweigerter Zugriff darf keine Metadaten schreiben.');
    }
    echo "flz_akut combined metadata validation tests passed\n";
}
