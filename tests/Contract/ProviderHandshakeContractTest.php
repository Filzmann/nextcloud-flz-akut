<?php

declare(strict_types=1);

/**
 * FR-02 Consumer-Handshake positiv: gegen die ECHTEN Provider-Contract-Klassen
 * des Workspaces (flz_kapazitaet, flzplaner, flz_organization) muss der Handshake
 * supports('1.0') bestätigen und der Gateway-Positivpfad weiter liefern.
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

    // --- Echte Provider-Contracts: Handshake muss 1.0 bestätigen und Fremdes ablehnen ---
    $contracts = [
        'flz_kapazitaet' => \OCA\FlzKapazitaet\PublicApi\V1\Contract::class,
        'flzplaner' => \OCA\FlzPlaner\PublicApi\V1\Contract::class,
        'flz_organization' => \OCA\FlzOrganization\PublicApi\V1\Contract::class,
    ];
    foreach ($contracts as $appId => $class) {
        if (!class_exists($class)) $fail('Provider-Contract fehlt: ' . $class);
        if ($class::APP_ID !== $appId) $fail($class . '::APP_ID falsch.');
        if ($class::VERSION !== '1.0') $fail($class . '::VERSION muss 1.0 sein.');
        if (!$class::supports('1.0')) $fail($class . '::supports muss 1.0 bestätigen.');
        if ($class::supports('2.0') || $class::supports('')) $fail($class . '::supports darf fremde Versionen nicht bestätigen.');
    }

    $shifts = [['starts_at' => '2030-01-01T10:00:00+00:00', 'ends_at' => '2030-01-01T12:00:00+00:00']];

    // --- Positivpfad CapacityGateway mit unterstütztem Vertrag ---
    $capacityDispatcher = new class implements IEventDispatcher {
        public function dispatchTyped(object $event): object {
            if ($event instanceof CapacityQueryEvent) {
                $event->add(new CapacityInterval('as1', '2030-01-01', 'nacht', 'Vertretung'));
            }
            return $event;
        }
    };
    $capacities = (new CapacityGateway($capacityDispatcher))->forShifts($shifts, ['as1']);
    if ($capacities !== [['uid' => 'as1', 'day' => '2030-01-01', 'restriction' => 'nacht', 'note' => 'Vertretung']]) {
        $fail('CapacityGateway-Positivpfad nach Handshake verletzt: ' . json_encode($capacities));
    }

    // --- Positivpfad AbsenceGateway mit unterstütztem Vertrag ---
    $absenceDispatcher = new class implements IEventDispatcher {
        public function dispatchTyped(object $event): object {
            if ($event instanceof AbsenceQueryEvent) {
                $event->add(new AbsenceInterval('as1', new DateTimeImmutable('2030-01-01T00:00:00+00:00'), new DateTimeImmutable('2030-01-02T00:00:00+00:00'), 'approved'));
            }
            return $event;
        }
    };
    $absences = (new AbsenceGateway($absenceDispatcher))->forShifts($shifts, ['as1']);
    if (count($absences) !== 1 || $absences[0]['uid'] !== 'as1' || $absences[0]['status'] !== 'approved') {
        $fail('AbsenceGateway-Positivpfad nach Handshake verletzt: ' . json_encode($absences));
    }

    // --- Positivpfad PlanerCatalogGateway mit unterstütztem Vertrag ---
    \OCP\Server::$instances['OCA\\FlzPlaner\\PublicApi\\V1\\AcuteShiftCatalogProvider'] = new class {
        /** @param list<string> $bureauKeys @return list<AcuteShiftTeam> */
        public function teamsForBureaux(array $bureauKeys): array {
            return [new AcuteShiftTeam('team-a', 'Team A', 'b1', [['key' => 'f', 'label' => 'Früh', 'startsAt' => '08:00', 'endsAt' => '14:00']], [])];
        }
    };
    $apps = new class implements IAppManager {
        public function getEnabledApps(): array { return ['flz_akut', 'flzplaner']; }
    };
    $catalog = (new PlanerCatalogGateway($apps))->teams(['b1']);
    if ($catalog['status'] !== 'AVAILABLE' || count($catalog['teams']) !== 1 || $catalog['teams'][0]['teamCode'] !== 'team-a') {
        $fail('PlanerCatalogGateway-Positivpfad nach Handshake verletzt: ' . json_encode($catalog));
    }

    echo "ProviderHandshakeContractTest: OK\n";
}
