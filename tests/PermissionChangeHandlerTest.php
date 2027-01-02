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

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event {} }
    if (!interface_exists(IEventListener::class)) { interface IEventListener { public function handle(Event $event): void; } }
}

namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
    interface PermissionChangeHandler {
        public function descriptor(): PermissionChangeHandlerDescriptor;
        public function supports(string $objectType, string $object, string $appId): bool;
        public function grant(string $object, string $appId, string $group): array;
        public function revoke(string $object, string $appId, string $group): array;
    }
    interface DetailedPermissionChangeHandler extends PermissionChangeHandler {
        public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool;
        public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
        public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
    }
    final class PermissionChangeHandlerDescriptor {
        public function __construct(private string $appId, private string $displayName, private string $contractVersion, private array $capabilities) {}
        public function appId(): string { return $this->appId; }
        public function capabilities(): array { return $this->capabilities; }
    }
    final class RegisterPermissionChangeHandlersEvent extends \OCP\EventDispatcher\Event {
        public array $registered = [];
        public function register(PermissionChangeHandler $handler): void { $this->registered[$handler->descriptor()->appId()] = $handler; }
        public function handlers(): array { return $this->registered; }
    }
}

namespace {
    use OCA\FlzAkut\Permission\AkutPermissionChangeHandler;
    use OCA\FlzAkut\Permission\AkutPermissionChangeHandlerListener;
    use OCA\FlzAkut\Service\AkutCapability;
    use OCA\FlzAkut\Service\OrganizationGateway;
    use OCA\FlzAkut\Service\PermissionSettingsService;
    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
    use OCP\EventDispatcher\Event;

    require_once dirname(__FILE__) . '/bootstrap.php';

    $fail = static function (string $message): void { throw new RuntimeException($message); };
    $assertTrue = static function (bool $cond, string $message) use ($fail): void { if (!$cond) $fail($message); };
    $assertSame = static function ($expected, $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' | erwartet: ' . var_export($expected, true) . ', erhalten: ' . var_export($actual, true));
    };

    $snapshot = [
        'status' => 'AVAILABLE',
        'roles' => [
            'office' => ['groupId' => 'Buero', 'label' => 'Büroorganisation'],
            'eb' => ['groupId' => 'EB', 'label' => 'Einsatzbegleitung'],
            'bl' => ['groupId' => 'BL', 'label' => 'Büroleitung'],
            'deputy_bl' => ['groupId' => 'StvBL', 'label' => 'Stellvertretende Büroleitung'],
        ],
        'areas' => [],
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
    $settings = new PermissionSettingsService($config, $organization, $groups);
    $handler = new AkutPermissionChangeHandler($settings);

    // Descriptor + Supports
    $assertSame('flz_akut', $handler->descriptor()->appId(), 'Descriptor-App-ID');
    $assertSame(['right-change'], $handler->descriptor()->capabilities(), 'Descriptor-Capability');
    $assertTrue($handler->supports('Akutschicht', 'Eigenes Büro', 'flz_akut'), 'supports eigene App');
    $assertTrue(!$handler->supports('Akutschicht', 'Eigenes Büro', 'flzrooms'), 'supports fremde App abgelehnt');
    $assertTrue($handler->supportsDetailed('Akutschicht', 'Eigenes Büro', 'acute.shift.read', 'flz_akut'), 'supportsDetailed Akut-Recht');
    $assertTrue(!$handler->supportsDetailed('Datenschutzkonfiguration', 'Aufbewahrung', 'acute.retention.manage', 'flz_akut'), 'DPO-Zeile bleibt read-only');
    $assertTrue(!$handler->supportsDetailed('App-Konfiguration', 'Berechtigungen', 'acute.permissions.manage', 'flz_akut'), 'Admin-Zeile bleibt read-only');
    $assertTrue(!$handler->supportsDetailed('Akutschicht', 'Eigenes Büro', 'unbekannt', 'flz_akut'), 'unbekanntes Recht abgelehnt');

    // Base grant/revoke ohne Permission-Key -> DomainException
    foreach (['grant', 'revoke'] as $method) {
        try {
            $handler->{$method}('Eigenes Büro', 'flz_akut', 'BL');
            $fail('Base ' . $method . ' muss DomainException werfen');
        } catch (DomainException $e) {
            $assertTrue(true, '');
        }
    }

    // Default: alle vier Rollen -> Gruppen Buero,EB,BL,StvBL
    $assertSame(['Buero', 'EB', 'BL', 'StvBL'], $settings->effectiveRoleGroups(AkutCapability::READ), 'Default read');

    // Revoke BL aus acute.shift.read
    $result = $handler->revokeDetailed('Akutschicht', 'Eigenes Büro', 'acute.shift.read', 'flz_akut', 'BL');
    $assertSame(['Buero', 'EB', 'BL', 'StvBL'], $result['before'], 'revoke before');
    $assertSame(['Buero', 'EB', 'StvBL'], $result['after'], 'revoke after');
    $assertSame(['Buero', 'EB', 'StvBL'], $settings->effectiveRoleGroups(AkutCapability::READ), 'revoke persistiert nativ');
    $assertSame(['office', 'eb', 'deputy_bl'], $settings->roleKeys(AkutCapability::READ), 'revoke schreibt Rollenliste ohne bl');

    // Grant BL zurück
    $result = $handler->grantDetailed('Akutschicht', 'Eigenes Büro', 'acute.shift.read', 'flz_akut', 'BL');
    $assertSame(['Buero', 'EB', 'StvBL'], $result['before'], 'grant before');
    $assertSame(['Buero', 'EB', 'BL', 'StvBL'], $result['after'], 'grant after');

    // Idempotenz
    $result = $handler->grantDetailed('Akutschicht', 'Eigenes Büro', 'acute.shift.read', 'flz_akut', 'BL');
    $assertSame($result['before'], $result['after'], 'grant idempotent');

    // Anderes Recht unberührt
    $assertSame(['Buero', 'EB', 'BL', 'StvBL'], $settings->effectiveRoleGroups(AkutCapability::CREATE), 'anderes Recht unberührt');

    // Unbekannte Gruppe -> InvalidArgumentException, keine Änderung
    $beforeStore = $config->values['permission_roles_' . AkutCapability::READ];
    try {
        $handler->grantDetailed('Akutschicht', 'Eigenes Büro', 'acute.shift.read', 'flz_akut', 'Unbekannt');
        $fail('Unbekannte Gruppe muss InvalidArgumentException werfen');
    } catch (InvalidArgumentException $e) {
        $assertTrue(true, '');
    }
    $assertSame($beforeStore, $config->values['permission_roles_' . AkutCapability::READ], 'Fehlerfall schreibt nicht');

    // Unbekanntes Recht -> InvalidArgumentException
    try {
        $handler->grantDetailed('App-Konfiguration', 'Berechtigungen', 'acute.permissions.manage', 'flz_akut', 'BL');
        $fail('Nicht schreibbares Recht muss InvalidArgumentException werfen');
    } catch (InvalidArgumentException $e) {
        $assertTrue(true, '');
    }

    // Listener registriert den Handler am Event
    $event = new RegisterPermissionChangeHandlersEvent();
    $listener = new AkutPermissionChangeHandlerListener($handler);
    $assertTrue($listener instanceof \OCP\EventDispatcher\IEventListener, 'Listener erfüllt Eventvertrag');
    $listener->handle(new Event());
    $assertSame([], $event->handlers(), 'fremde Events werden ignoriert');
    $listener->handle($event);
    $assertSame($handler, $event->handlers()['flz_akut'] ?? null, 'Handler wird am right-change-Event registriert');

    echo "Akut permission change handler tests passed\n";
}
