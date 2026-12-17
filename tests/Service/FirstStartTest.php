<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
    interface IGroupManager {
        public function get(string $gid): ?object;
        public function getUserGroupIds(object $user): array;
    }
}

namespace {
    use OCA\FlzAkut\Service\AkutCapability;
    use OCA\FlzAkut\Service\OrganizationGateway;
    use OCA\FlzAkut\Service\PermissionSettingsService;

    require_once dirname(__DIR__) . '/bootstrap.php';

    $snapshot = [
        'status' => 'AVAILABLE',
        'roles' => [
            'office' => ['groupId' => 'Buero', 'label' => 'Büroorganisation'],
            'eb' => ['groupId' => 'EB', 'label' => 'Einsatzbegleitung'],
            'bl' => ['groupId' => 'BL', 'label' => 'Büroleitung'],
            'deputy_bl' => ['groupId' => 'StvBL', 'label' => 'Stellvertretende Büroleitung'],
        ],
        'areas' => ['nord' => ['groupId' => 'Bereich-Nordost', 'label' => 'Nord']],
    ];
    $organization = new class($snapshot) extends OrganizationGateway {
        public function __construct(private array $value) {}
        public function snapshot(): array { return $this->value; }
    };
    $config = new class implements \OCP\IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default): string { return $this->values[$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$key] = $value; }
    };
    $groups = new class implements \OCP\IGroupManager {
        public function get(string $gid): ?object { return in_array($gid, ['Buero', 'EB', 'BL', 'StvBL'], true) ? (object)['gid' => $gid] : null; }
        public function getUserGroupIds(object $user): array { return []; }
    };

    // Erststart ist offen, solange die Grundeinstellungen nie gespeichert wurden.
    $settings = new PermissionSettingsService($config, $organization, $groups);
    if ($settings->firstStartDone()) {
        throw new RuntimeException('Ohne gespeicherte Rechtezuordnung muss der Erststart offen sein.');
    }

    // Speichern der Rechtezuordnung schließt den Erststart ab.
    $defaults = [];
    foreach (AkutCapability::actionCapabilities() as $capability) {
        $defaults[$capability] = ['office', 'eb', 'bl', 'deputy_bl'];
    }
    $settings->update($defaults);
    if (!$settings->firstStartDone()) {
        throw new RuntimeException('Nach dem Speichern der Rechtezuordnung muss der Erststart abgeschlossen sein.');
    }

    // "Später einrichten" schließt den Erststart ab, ohne die Zuordnung zu verändern.
    $config2 = new class implements \OCP\IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default): string { return $this->values[$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$key] = $value; }
    };
    $settings2 = new PermissionSettingsService($config2, $organization, $groups);
    $before = $settings2->current();
    $settings2->defer();
    if (!$settings2->firstStartDone()) {
        throw new RuntimeException('Nach "Später einrichten" muss der Erststart abgeschlossen sein.');
    }
    if ($settings2->current() !== $before) {
        throw new RuntimeException('"Später einrichten" darf die Rechtezuordnung nicht verändern.');
    }

    // Ungültiges Speichern schließt den Erststart nicht ab und verändert nichts.
    $config3 = new class implements \OCP\IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default): string { return $this->values[$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$key] = $value; }
    };
    $settings3 = new PermissionSettingsService($config3, $organization, $groups);
    try {
        $settings3->update(['read' => ['fremd']]);
        throw new RuntimeException('Ungültige Zuordnung wurde akzeptiert.');
    } catch (DomainException) {}
    if ($settings3->firstStartDone()) {
        throw new RuntimeException('Ein abgelehntes Speichern darf den Erststart nicht abschließen.');
    }

    echo "flz_akut first-start tests passed\n";
}
