<?php

declare(strict_types=1);

/**
 * FR-02 Consumer-Handshake: Provider, deren Contract eine nicht unterstützte
 * Version meldet (oder gar keinen Handshake führen), müssen fail-closed
 * behandelt werden — leere Ergebnisse / INCOMPATIBLE, niemals Rechte oder
 * Fallback-Daten. Die Provider-Contract-Klassen werden in diesem isolierten
 * Testprozess als Stubs mit supports() === false deklariert.
 */

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event { public function __construct() {} } }
    if (!interface_exists(IEventDispatcher::class)) { interface IEventDispatcher { public function dispatchTyped(object $event): object; } }
}

namespace OCP\App {
    if (!interface_exists(IAppManager::class)) { interface IAppManager { public function getEnabledApps(): array; } }
}

namespace OCP {
    if (!class_exists(Server::class)) {
        class Server {
            /** @var array<string,object> */
            public static array $instances = [];
            public static function get(string $class): object {
                return self::$instances[$class] ?? throw new \RuntimeException('Kein Server-Stub für ' . $class);
            }
        }
    }
}

namespace OCA\FlzKapazitaet\PublicApi\V1 {
    {
        final class Contract {
            public const APP_ID = 'flz_kapazitaet';
            public const VERSION = '1.0';
            public static function supports(string $requestedVersion): bool { return false; } // Handshake schlägt fehl
        }
    }
}

namespace OCA\FlzPlaner\PublicApi\V1 {
    {
        final class Contract {
            public const APP_ID = 'flzplaner';
            public const VERSION = '1.0';
            public static function supports(string $requestedVersion): bool { return false; } // Handshake schlägt fehl
        }
    }
}

namespace OCA\FlzOrganization\PublicApi\V1 {
    {
        final class Contract {
            public const APP_ID = 'flz_organization';
            public const VERSION = '1.0';
            public static function supports(string $requestedVersion): bool { return false; } // Handshake schlägt fehl
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzAkut\Service\AbsenceGateway;
    use OCA\FlzAkut\Service\CapacityGateway;
    use OCA\FlzAkut\Service\PlanerCatalogGateway;
    use OCA\FlzKapazitaet\PublicApi\V1\CapacityInterval;
    use OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent;
    use OCA\FlzOrganization\PublicApi\V1\AbsenceInterval;
    use OCA\FlzOrganization\PublicApi\V1\AbsenceQueryEvent;
    use OCA\FlzPlaner\PublicApi\V1\AcuteShiftTeam;
    use OCP\App\IAppManager;
    use OCP\EventDispatcher\IEventDispatcher;

    $fail = static function (string $message): void { throw new RuntimeException($message); };

    $shifts = [['starts_at' => '2030-01-01T10:00:00+00:00', 'ends_at' => '2030-01-01T12:00:00+00:00']];

    // CapacityGateway: antwortender Listener, aber Provider-Vertrag nicht unterstützt -> fail-closed leer.
    $capacityDispatcher = new class implements IEventDispatcher {
        public function dispatchTyped(object $event): object {
            if ($event instanceof CapacityQueryEvent) {
                $event->add(new CapacityInterval('as1', '2030-01-01', '', 'Notiz'));
            }
            return $event;
        }
    };
    if ((new CapacityGateway($capacityDispatcher))->forShifts($shifts, ['as1']) !== []) {
        $fail('CapacityGateway muss bei nicht unterstützter Provider-Version fail-closed leer liefern.');
    }

    // AbsenceGateway: antwortender Listener, aber Provider-Vertrag nicht unterstützt -> fail-closed leer.
    $absenceDispatcher = new class implements IEventDispatcher {
        public function dispatchTyped(object $event): object {
            if ($event instanceof AbsenceQueryEvent) {
                $event->add(new AbsenceInterval('as1', new DateTimeImmutable('2030-01-01T00:00:00+00:00'), new DateTimeImmutable('2030-01-02T00:00:00+00:00'), 'planned'));
            }
            return $event;
        }
    };
    if ((new AbsenceGateway($absenceDispatcher))->forShifts($shifts, ['as1']) !== []) {
        $fail('AbsenceGateway muss bei nicht unterstützter Provider-Version fail-closed leer liefern.');
    }

    // PlanerCatalogGateway: Provider-Klassen vorhanden, aber Vertrag nicht unterstützt -> INCOMPATIBLE.
    \OCP\Server::$instances['OCA\\FlzPlaner\\PublicApi\\V1\\AcuteShiftCatalogProvider'] = new class {
        /** @param list<string> $bureauKeys @return list<AcuteShiftTeam> */
        public function teamsForBureaux(array $bureauKeys): array {
            return [new AcuteShiftTeam('team-a', 'Team A', 'b1', [], [])];
        }
    };
    $apps = new class implements IAppManager {
        public function getEnabledApps(): array { return ['flz_akut', 'flzplaner']; }
    };
    $result = (new PlanerCatalogGateway($apps))->teams(['b1']);
    if ($result['status'] !== 'INCOMPATIBLE' || $result['teams'] !== []) {
        $fail('PlanerCatalogGateway muss bei nicht unterstützter Provider-Version INCOMPATIBLE mit leeren Teams liefern: ' . json_encode($result));
    }

    echo "ProviderVersionMismatchContractTest: OK\n";
}
