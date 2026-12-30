<?php

declare(strict_types=1);

namespace OCP\App {
    if (!interface_exists(IAppManager::class)) { interface IAppManager { public function isEnabledForUser($appId, $user = null); } }
}

namespace OCP {
    if (!interface_exists(IServerContainer::class)) { interface IServerContainer { public function get(string $class); } }
}

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event { public function __construct() {} } }
    if (!interface_exists(IEventDispatcher::class)) { interface IEventDispatcher { public function dispatchTyped(object $event): void; } }
}

namespace OCP {
    if (!interface_exists(IConfig::class)) { interface IConfig { public function getSystemValueString(string $key, string $default = ''); } }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzAkut\Domain\ShiftWorkflow;
    use OCA\FlzAkut\Vendor\Filzmann\Shared\Capacity\V1\CapacityQueryClient;
    use OCA\FlzAkut\Vendor\Filzmann\Shared\Dpa\V1\DpaDMarkClient;
    use OCA\FlzAkut\Service\DpaOfferLogger;
    use OCA\FlzKapazitaet\PublicApi\V1\CapacityInterval;
    use OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent;
    use OCA\FlzAkut\Tests\Support\InMemoryShiftStore;
    use OCA\FlzDpa\PublicApi\V1\DpaDMarkProvider;
    use OCP\App\IAppManager;
    use OCP\IServerContainer;

    /*
     * Invariante: Jedes Schichtangebot (addContact) und jede Zusage/Vermittlung
     * (accept) an eine D-markierte DPA-AS wird in flz_akut_dpa_log mitgeloggt;
     * nicht markierte AS und deaktiviertes flz_dpa erzeugen keine Einträge.
     */
    $fail = static function (string $message): void { throw new RuntimeException($message); };
    $assertSame = static function (mixed $expected, mixed $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' Erwartet: ' . var_export($expected, true) . '; erhalten: ' . var_export($actual, true));
    };

    $appManager = static function (bool $enabled): IAppManager {
        return new class($enabled) implements IAppManager {
            public function __construct(private bool $enabled) {}
            public function isEnabledForUser($appId, $user = null) { return $this->enabled && $appId === 'flz_dpa'; }
        };
    };
    $container = static function (array $uids, array $capacities = []): IServerContainer {
        return new class($uids, $capacities) implements IServerContainer {
            public function __construct(private array $uids, private array $capacities) {}
            public function get(string $class) {
                if ($class !== DpaDMarkProvider::class) throw new RuntimeException('Unbekannte Klasse: ' . $class);
                return new DpaDMarkProvider(['contract' => 'dpa-d-marked', 'version' => '1.0', 'uids' => $this->uids, 'capacities' => $this->capacities]);
            }
        };
    };
    $dmark = static fn (bool $enabled, array $uids, array $capacities = []): DpaDMarkClient => new DpaDMarkClient($appManager($enabled), $container($uids, $capacities));
    // Kapazitäts-Check: flz_kapazitaet-Stub meldet für as-d am 2030-06-03 eine Ganztags-Kapazität.
    $config = new class implements \OCP\IConfig {
        public function getSystemValueString(string $key, string $default = ''): string { return $key === 'timezone' ? 'UTC' : $default; }
    };
    $dispatcher = static function (array $intervals): \OCP\EventDispatcher\IEventDispatcher {
        return new class($intervals) implements \OCP\EventDispatcher\IEventDispatcher {
            public function __construct(private array $intervals) {}
            public function dispatchTyped(object $event): void {
                if ($event instanceof CapacityQueryEvent) {
                    foreach ($this->intervals as $interval) $event->add($interval);
                }
            }
        };
    };
    $logger = static fn (bool $enabled, array $uids, $store, array $intervals = [], array $capacities = []): DpaOfferLogger =>
        new DpaOfferLogger($dmark($enabled, $uids, $capacities), $store, new CapacityQueryClient($dispatcher($intervals), $config));

    // Allow: Angebot und Zusage an D-markierte AS werden geloggt.
    $store = new InMemoryShiftStore();
    $workflow = new ShiftWorkflow($store, null, null, $logger(true, ['as-d'], $store, [new CapacityInterval('as-d', '2030-06-03')], ['as-d' => 4000]));
    $shift = $workflow->create('TeamA', 'west', '2030-06-03T08:00:00+02:00', '2030-06-03T20:00:00+02:00', '', null, 'dispatcher-a');
    $id = (int)$shift['id'];
    $workflow->addContact($id, 'as-d', 'phone', 'declined', '2030-06-02T10:00:00+02:00', 'dispatcher-a', null, null);
    $workflow->addContact($id, 'as-other', 'sms', 'accepted', '2030-06-02T10:05:00+02:00', 'dispatcher-a', null, null);
    $workflow->accept($id, 'as-d', 'ABC', '2030-06-02T11:00:00+02:00', true, 'dispatcher-a');
    $log = $store->listDpaLogForShift($id);
    $assertSame(2, count($log), 'Nur die D-markierte AS darf geloggt werden (Angebot + Zusage).');
    $assertSame('offer', $log[0]['kind'], 'Kontaktversuch muss als offer geloggt werden.');
    $assertSame('phone', $log[0]['channel'], 'Der Kanal muss im Log stehen.');
    $assertSame('declined', $log[0]['outcome'], 'Absage muss als outcome mitgeloggt werden.');
    $assertSame('as-d', $log[0]['assistant_uid'], 'Die AS muss im Log stehen.');
    $assertSame('accept', $log[1]['kind'], 'Vermittlung muss als accept geloggt werden.');
    $assertSame('within', $log[0]['capacity_check'], 'Angebot innerhalb der deklarierten Arbeitskapazität muss als within geloggt werden.');
    $assertSame(4000, $log[0]['capacity_hundredths'], 'Die deklarierte Absicherung muss im Log stehen.');
    $assertSame('within', $log[1]['capacity_check'], 'Auch die Vermittlung muss den Kapazitäts-Check führen.');
    $assertSame(2, count($store->listDpaLogForAssistant('as-d')), 'Pro-AS-Abfrage muss beide Einträge liefern.');
    $assertSame([], $store->listDpaLogForAssistant('as-other'), 'Nicht markierte AS darf keine Einträge haben.');

    // Fail-closed: flz_dpa deaktiviert => kein Logging, Workflow arbeitet normal.
    $storeOff = new InMemoryShiftStore();
    $workflowOff = new ShiftWorkflow($storeOff, null, null, $logger(false, ['as-d'], $storeOff));
    $shiftOff = $workflowOff->create('TeamA', 'west', '2030-06-03T08:00:00+02:00', '2030-06-03T20:00:00+02:00', '', null, 'dispatcher-a');
    $workflowOff->addContact((int)$shiftOff['id'], 'as-d', 'phone', 'accepted', '2030-06-02T10:00:00+02:00', 'dispatcher-a', null, null);
    $workflowOff->accept((int)$shiftOff['id'], 'as-d', 'ABC', '2030-06-02T11:00:00+02:00', true, 'dispatcher-a');
    $assertSame([], $storeOff->listDpaLogForShift((int)$shiftOff['id']), 'Ohne flz_dpa darf nichts geloggt werden.');
    $assertSame('mediated', $storeOff->get((int)$shiftOff['id'])['state'], 'Der Workflow muss ohne flz_dpa normal funktionieren.');

    // Kapazitäts-Korrelation: keine Kapazitätsmeldung überlappt => outside.
    $storeOut = new InMemoryShiftStore();
    $workflowOut = new ShiftWorkflow($storeOut, null, null, $logger(true, ['as-d'], $storeOut, []));
    $shiftOut = $workflowOut->create('TeamA', 'west', '2030-06-03T08:00:00+02:00', '2030-06-03T20:00:00+02:00', '', null, 'dispatcher-a');
    $workflowOut->addContact((int)$shiftOut['id'], 'as-d', 'phone', 'open', '2030-06-02T10:00:00+02:00', 'dispatcher-a', null, null);
    $logOut = $storeOut->listDpaLogForShift((int)$shiftOut['id']);
    $assertSame('outside', $logOut[0]['capacity_check'] ?? null, 'Ohne überlappende Kapazitätsmeldung muss outside geloggt werden.');
    if (!array_key_exists('capacity_hundredths', $logOut[0]) || $logOut[0]['capacity_hundredths'] !== null) $fail('Ohne capacities im Payload muss capacity_hundredths null sein.');

    // Ohne Logger (null) bleibt der Workflow unverändert funktionsfähig.
    $storeNull = new InMemoryShiftStore();
    $workflowNull = new ShiftWorkflow($storeNull);
    $shiftNull = $workflowNull->create('TeamA', 'west', '2030-06-03T08:00:00+02:00', '2030-06-03T20:00:00+02:00', '', null, 'dispatcher-a');
    $workflowNull->addContact((int)$shiftNull['id'], 'as-d', 'phone', 'open', '2030-06-02T10:00:00+02:00', 'dispatcher-a', null, null);
    $assertSame('open', $storeNull->get((int)$shiftNull['id'])['state'], 'Kontakt ohne Logger darf den Schichtzustand nicht ändern.');

    echo "ShiftWorkflowDpaLogTest: OK\n";
}
