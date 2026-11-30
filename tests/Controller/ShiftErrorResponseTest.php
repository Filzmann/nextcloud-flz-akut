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

namespace Psr\Log
{
    interface LoggerInterface
    {
        public function error(string $message, array $context = []): void;
    }
}

namespace OCA\FlzAkut\AppInfo
{
    final class Application
    {
        public const APP_ID = 'flz_akut';
    }
}

namespace
{
    require_once dirname(__DIR__) . '/bootstrap.php';

    $controllerClass = new ReflectionClass(\OCA\FlzAkut\Controller\ShiftController::class);
    $controller = $controllerClass->newInstanceWithoutConstructor();
    $controllerClass->getProperty('l10n')->setValue($controller, new \OCA\FlzAkut\Tests\Support\FakeL10N());
    $logger = new class implements \Psr\Log\LoggerInterface
    {
        public array $errors = [];
        public function error(string $message, array $context = []): void
        {
            $this->errors[] = [$message, $context];
        }
    };
    // The response boundary is tested directly; route authorization has its own contract tests.
    if ($controllerClass->hasProperty('logger'))
    {
        $controllerClass->getProperty('logger')->setValue($controller, $logger);
    }
    $respond = $controllerClass->getMethod('respond');
    $response = $respond->invoke($controller, static fn(): array => throw new RuntimeException('synthetic-sensitive-payload'));
    if ($response->status !== 503 || count($logger->errors) !== 1)
    {
        throw new RuntimeException('Unerwartete Fehler müssen 503 liefern und diagnostizierbar bleiben.');
    }
    if (str_contains(json_encode([$response->data, $logger->errors], JSON_THROW_ON_ERROR), 'synthetic-sensitive-payload'))
    {
        throw new RuntimeException('Antwort und Diagnose dürfen keine Request- oder Exception-Payload übernehmen.');
    }
    if (($logger->errors[0][1]['exception_class'] ?? null) !== RuntimeException::class)
    {
        throw new RuntimeException('Die technische Fehlerklasse muss die Diagnose eingrenzen.');
    }
    foreach ([new InvalidArgumentException('Ungültig'), new DomainException('Verweigert')] as $exception)
    {
        $response = $respond->invoke($controller, static fn(): array => throw $exception);
        if ($response->status !== ($exception instanceof InvalidArgumentException ? 400 : 403) || count($logger->errors) !== 1)
        {
            throw new RuntimeException('Erwartete Fachfehler behalten ihren Status ohne unerwartete Fehlerdiagnose.');
        }
    }
    echo "flz_akut shift error response tests passed\n";
}
