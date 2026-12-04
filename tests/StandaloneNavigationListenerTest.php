<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    class Event {}
    interface IEventListener { public function handle(Event $event): void; }
}
namespace OCP\Navigation\Events {
    class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {}
}
namespace OC {
    class CapabilitiesManager {
        public function registerCapability(callable $callable): void {}
        public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; }
    }
}
namespace OCP {
    interface INavigationManager {
        public const TYPE_APPS = 'link';
        public function add(callable $entry): void;
    }
    interface IUser {}
    interface IUserSession { public function getUser(): ?IUser; }
    interface IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string;
        public function imagePath(string $appName, string $file): string;
    }
}
namespace OCP\App {
    interface IAppManager { public function isEnabledForUser($appId, $user = null); }
}

namespace {
    use OCA\FlzAkut\Listener\StandaloneNavigationListener;
    use OCA\FlzAkut\Tests\Support\FakeL10N;
    use OCP\App\IAppManager;
    use OC\CapabilitiesManager;
    use OCP\EventDispatcher\Event;
    use OCP\INavigationManager;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

    require_once __DIR__ . '/bootstrap.php';

    /**
     * Baut einen Listener mit frischer Navigation und einschaltbarer
     * OrgSuite-/Capability-Sicht. $capabilities === null simuliert eine
     * fehlende Capability-Quelle (read() liefert null); $throws simuliert
     * einen fehlerhaften CapabilitiesManager (alte OrgSuite, Provider-Fehler).
     */
    $makeListener = static function (bool $suiteEnabled, ?array $capabilities, bool $throws = false): array {
        $user = new class implements IUser {};
        $session = new class($user) implements IUserSession {
            public function __construct(private ?IUser $user) {}
            public function getUser(): ?IUser { return $this->user; }
        };
        $apps = new class implements IAppManager {
            public bool $suiteEnabled = false;
            public function isEnabledForUser($appId, $user = null): bool {
                return $appId === 'orgsuite' && $this->suiteEnabled;
            }
        };
        $apps->suiteEnabled = $suiteEnabled;
        $navigation = new class implements INavigationManager {
            public array $entries = [];
            public function add(callable $entry): void { $this->entries[] = $entry; }
        };
        $url = new class implements IURLGenerator {
            public function linkToRoute(string $routeName, array $arguments = []): string {
                return '/route/' . $routeName;
            }
            public function imagePath(string $appName, string $file): string {
                return '/image/' . $appName . '/' . $file;
            }
        };
        $caps = new class($capabilities, $throws) extends CapabilitiesManager {
            public function __construct(private ?array $capabilities, private bool $throws) {}
            public function registerCapability(callable $callable): void {}
            public function getCapabilities(bool $public = false, bool $initialState = false): array {
                if ($this->throws) {
                    throw new RuntimeException('capabilities broken');
                }
                return $this->capabilities ?? [];
            }
        };
        return [new StandaloneNavigationListener($session, $apps, $navigation, $caps, $url, new FakeL10N()), $navigation];
    };

    // Fall a: fremdes Event registriert nichts
    [$listener, $navigation] = $makeListener(false, null);
    $listener->handle(new Event());
    if ($navigation->entries !== []) {
        throw new RuntimeException('Ein fremdes Event registriert die Akut-Navigation.');
    }

    // Fall b: OrgSuite deaktiviert -> eigener Standalone-Eintrag mit exakt den bisherigen Feldern
    [$listener, $navigation] = $makeListener(false, null);
    $listener->handle(new LoadAdditionalEntriesEvent());
    $entry = ($navigation->entries[0] ?? static fn(): array => [])();
    if (($entry['id'] ?? null) !== 'flz_akut'
        || ($entry['app'] ?? null) !== 'flz_akut'
        || ($entry['type'] ?? null) !== INavigationManager::TYPE_APPS
        || ($entry['type'] ?? null) !== 'link'
        || ($entry['href'] ?? null) !== '/route/flz_akut.page.index'
        || ($entry['icon'] ?? null) !== '/image/flz_akut/app.svg'
        || ($entry['name'] ?? null) !== 'Akutschichtvermittlung'
        || ($entry['order'] ?? null) !== 86) {
        throw new RuntimeException('Akut erhält keinen app-lokalen Standalone-Einstieg mit den exakten bisherigen Werten.');
    }

    // Fall c: OrgSuite aktiv, Capability fehlt/fehlerhaft (alte Version) -> kein eigener Eintrag
    [$listener, $navigation] = $makeListener(true, null);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if ($navigation->entries !== []) {
        throw new RuntimeException('Fehlende SuiteMenuCapability muss den Standalone-Einstieg unterdrücken.');
    }
    [$listener, $navigation] = $makeListener(true, null, throws: true);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if ($navigation->entries !== []) {
        throw new RuntimeException('Fehlerhafte Capability-Quelle muss den Standalone-Einstieg unterdrücken.');
    }

    // Fall d: OrgSuite aktiv, menu_enabled === false -> eigener Eintrag
    [$listener, $navigation] = $makeListener(true, ['orgsuite' => ['menu_enabled' => false, 'menu_apps' => ['flz' => ['flz_akut']]]]);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if (count($navigation->entries) !== 1) {
        throw new RuntimeException('menu_enabled === false muss den Standalone-Einstieg registrieren.');
    }

    // Fall e: OrgSuite aktiv, menu_enabled === true, eigene ID in menu_apps.flz -> kein eigener Eintrag
    [$listener, $navigation] = $makeListener(true, ['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzurlaub', 'flz_akut']]]]);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if ($navigation->entries !== []) {
        throw new RuntimeException('Eigene ID in menu_apps.flz muss den Standalone-Einstieg unterdrücken.');
    }

    // Fall f: OrgSuite aktiv, menu_enabled === true, menu_apps.flz ohne eigene ID -> eigener Eintrag (Fallback)
    [$listener, $navigation] = $makeListener(true, ['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzurlaub', 'flzroom']]]]);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if (count($navigation->entries) !== 1) {
        throw new RuntimeException('menu_apps.flz ohne eigene ID muss den Standalone-Einstieg als Fallback registrieren.');
    }
    $entry = ($navigation->entries[0] ?? static fn(): array => [])();
    if (($entry['id'] ?? null) !== 'flz_akut'
        || ($entry['href'] ?? null) !== '/route/flz_akut.page.index'
        || ($entry['name'] ?? null) !== 'Akutschichtvermittlung'
        || ($entry['order'] ?? null) !== 86) {
        throw new RuntimeException('Der Fallback-Eintrag muss exakt den bisherigen Werten entsprechen.');
    }

    // Fall g: OrgSuite aktiv, menu_enabled === true, menu_apps fehlt (alte OrgSuite) -> kein eigener Eintrag
    [$listener, $navigation] = $makeListener(true, ['orgsuite' => ['menu_enabled' => true]]);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if ($navigation->entries !== []) {
        throw new RuntimeException('Fehlendes menu_apps muss das bisherige Verhalten beibehalten (kein eigener Eintrag).');
    }

    // Fall h: kein CapabilitiesManager injiziert (null) -> Null-Objekt-Fallback im Konstruktor;
    // OrgSuite aktiv => fehlende Capability => kein eigener Eintrag
    $user = new class implements IUser {};
    $session = new class($user) implements IUserSession {
        public function __construct(private ?IUser $user) {}
        public function getUser(): ?IUser { return $this->user; }
    };
    $apps = new class implements IAppManager {
        public function isEnabledForUser($appId, $user = null): bool { return $appId === 'orgsuite'; }
    };
    $navigation = new class implements INavigationManager {
        public array $entries = [];
        public function add(callable $entry): void { $this->entries[] = $entry; }
    };
    $url = new class implements IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string { return '/route/' . $routeName; }
        public function imagePath(string $appName, string $file): string { return '/image/' . $appName . '/' . $file; }
    };
    $listener = new StandaloneNavigationListener($session, $apps, $navigation, null, $url, new FakeL10N());
    $listener->handle(new LoadAdditionalEntriesEvent());
    if ($navigation->entries !== []) {
        throw new RuntimeException('Null-Capabilities-Manager muss wie eine fehlende Capability behandelt werden.');
    }

    // info.xml: keine statische Navigation (sonst Duplikat zur OrgSuite-Liste)
    $info = (string)file_get_contents(dirname(__DIR__) . '/appinfo/info.xml');
    if (str_contains($info, '<navigations>')) {
        throw new RuntimeException('Statische Navigation würde den dynamischen Standalone-Vertrag duplizieren.');
    }

    echo "flz_akut standalone navigation tests passed\n";
}
