<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class, false)) {
        class Event {}
        interface IEventListener { public function handle(Event $event): void; }
    }
}
namespace OCP {
    if (!interface_exists(IAppConfig::class, false)) {
        interface IAppConfig {
            public function getValueString(string $appId, string $key, string $default): string;
            public function setValueString(string $appId, string $key, string $value): void;
        }
    }
    if (!interface_exists(IGroupManager::class, false)) {
        interface IGroupManager {
            public function get(string $gid): ?object;
            public function getUserGroupIds(object $user): array;
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzAkut\Listener\OrganizationRoleUsageQueryListener;
    use OCA\FlzAkut\Service\AkutCapability;
    use OCA\FlzAkut\Service\OrganizationGateway;
    use OCA\FlzAkut\Service\PermissionSettingsService;
    use OCA\FlzOrganization\PublicApi\V1\OrganizationRoleUsageQueryEvent;
    use OCP\EventDispatcher\Event;

    $organization = new class extends OrganizationGateway {
        public function __construct() {}
        public function snapshot(): array { return ['status' => 'MISSING', 'roles' => [], 'areas' => []]; }
    };
    $config = new class implements \OCP\IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default): string { return $this->values[$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$key] = $value; }
    };
    $groups = new class implements \OCP\IGroupManager {
        public function get(string $gid): ?object { return null; }
        public function getUserGroupIds(object $user): array { return []; }
    };
    $settings = new PermissionSettingsService($config, $organization, $groups);
    $listener = new OrganizationRoleUsageQueryListener($settings);

    // Ohne gespeicherte Zuordnung werden die Default-Rollenschlüssel gemeldet.
    $event = new OrganizationRoleUsageQueryEvent();
    $listener->handle($event);
    $used = $event->usedRoleKeys();
    if (array_keys($used) !== ['bl', 'deputy_bl', 'eb', 'office'] || $used['office'] !== ['flz_akut']) {
        throw new RuntimeException('Ohne gespeicherte Zuordnung müssen die Default-Rollenschlüssel unter flz_akut gemeldet werden.');
    }

    // Persistierte Abweichung: nur die tatsächlich gespeicherten Schlüssel werden gemeldet.
    foreach (AkutCapability::actionCapabilities() as $capability) {
        $config->values['permission_roles_' . $capability] = json_encode(['eb'], JSON_THROW_ON_ERROR);
    }
    $event = new OrganizationRoleUsageQueryEvent();
    $listener->handle($event);
    $used = $event->usedRoleKeys();
    if (array_keys($used) !== ['eb'] || $used['eb'] !== ['flz_akut']) {
        throw new RuntimeException('Die persistierten Rollenschlüssel müssen vollständig und unter flz_akut gemeldet werden.');
    }

    // Fremd-Events dürfen ignoriert werden.
    $listener->handle(new class extends Event {});
}
