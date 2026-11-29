<?php

declare(strict_types=1);

/**
 * TDD tests for SuiteMenuCapability consumer rule in StandaloneNavigationListener
 * 
 * Contract: Consumer apps show their own navigation entry when:
 * - orgsuite is NOT enabled for user (existing behavior, covered in StandaloneNavigationListenerTest.php)
 * - orgsuite IS enabled for user AND SuiteMenuCapability returns menu_enabled === false (NEW)
 * 
 * Consumer apps do NOT show their own navigation entry when:
 * - orgsuite IS enabled for user AND SuiteMenuCapability returns menu_enabled === true
 * - orgsuite IS enabled for user AND SuiteMenuCapability is missing/throws (defensive default)
 * 
 * This test file covers cases (b), (c), and (d) from the shared contract.
 * Case (a) is covered in the existing StandaloneNavigationListenerTest.php
 */

namespace OCP\EventDispatcher {
    class Event {}
    interface IEventListener { public function handle(Event $event): void; }
}
namespace OCP\Navigation\Events {
    class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {}
}
namespace OCP {
    interface IUser {}
    interface IUserSession { public function getUser(): ?IUser; }
    interface IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string;
        public function imagePath(string $appName, string $file): string;
    }
    interface IL10N {
        public function t(string $text, array $parameters = []): string;
    }
    interface INavigationManager {
        public const TYPE_APPS = 'link';
        public function add(callable $entry): void;
    }
    class Server {
        private static $mockInstances = [];
        public static function mock(string $className, $instance): void {
            self::$mockInstances[$className] = $instance;
        }
        public static function get(string $className) {
            if (isset(self::$mockInstances[$className])) {
                return self::$mockInstances[$className];
            }
            throw new \RuntimeException("Mock not configured for: $className");
        }
    }
}
namespace OCP\App {
    interface IAppManager { public function isEnabledForUser($appId, $user = null): bool; }
}

namespace OCA\FlzAkut\Tests\TestDoubles {
    class CapabilitiesManager {
        private array $capabilities;
        public function __construct(array $capabilities) {
            $this->capabilities = $capabilities;
        }
        public function getCapabilities(): array {
            return $this->capabilities;
        }
    }
    
    class ThrowingCapabilitiesManager {
        public function getCapabilities(): array {
            throw new \RuntimeException('Simulated capability error');
        }
    }
}

namespace {
    use OCA\FlzAkut\Listener\StandaloneNavigationListener;
    use OCA\FlzAkut\Tests\Support\FakeL10N;
    use OCA\FlzAkut\Tests\TestDoubles\CapabilitiesManager;
    use OCA\FlzAkut\Tests\TestDoubles\ThrowingCapabilitiesManager;
    use OCP\App\IAppManager;
    use OCP\EventDispatcher\Event;
    use OCP\INavigationManager;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
    use OCP\Server;

    require_once __DIR__ . '/../bootstrap.php';

    echo "Testing SuiteMenuCapability consumer rule for flz_akut\n";

    // Setup common mocks
    $user = new class implements IUser {};
    $session = new class($user) implements IUserSession {
        public function __construct(private ?IUser $user) {}
        public function getUser(): ?IUser { return $this->user; }
    };
    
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
    $l10n = new FakeL10N();
    
    $apps = new class implements IAppManager {
        public function isEnabledForUser($appId, $user = null): bool {
            return $appId === 'orgsuite';
        }
    };

    // Test case (b): orgsuite enabled + menu_enabled true -> NO entry
    echo "Test (b): orgsuite enabled, menu_enabled=true -> should NOT show entry\n";
    $navigation->entries = [];
    Server::mock('\OC\CapabilitiesManager', new CapabilitiesManager(['orgsuite' => ['menu_enabled' => true]]));
    $listener = new StandaloneNavigationListener($session, $apps, $navigation, $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if (count($navigation->entries) !== 0) {
        throw new RuntimeException('Test (b) failed: own entry shown when menu_enabled=true');
    }
    echo "  PASS: No entry registered\n";

    // Test case (c): orgsuite enabled + menu_enabled false -> own entry
    echo "Test (c): orgsuite enabled, menu_enabled=false -> should show entry\n";
    $navigation->entries = [];
    Server::mock('\OC\CapabilitiesManager', new CapabilitiesManager(['orgsuite' => ['menu_enabled' => false]]));
    $listener = new StandaloneNavigationListener($session, $apps, $navigation, $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if (count($navigation->entries) !== 1) {
        throw new RuntimeException('Test (c) failed: expected 1 entry, got ' . count($navigation->entries));
    }
    $entry = ($navigation->entries[0])();
    if (($entry['id'] ?? null) !== 'flz_akut') {
        throw new RuntimeException('Test (c) failed: wrong entry ID');
    }
    echo "  PASS: Entry registered\n";

    // Test case (d): orgsuite enabled + capability throws -> NO entry
    echo "Test (d): orgsuite enabled, Server::get throws -> should NOT show entry\n";
    $navigation->entries = [];
    Server::mock('\OC\CapabilitiesManager', new ThrowingCapabilitiesManager());
    $listener = new StandaloneNavigationListener($session, $apps, $navigation, $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if (count($navigation->entries) !== 0) {
        throw new RuntimeException('Test (d) failed: own entry shown when capability throws');
    }
    echo "  PASS: No entry registered (exception caught)\n";

    // Test case (b variant): orgsuite enabled + menu_enabled missing -> NO entry
    echo "Test (b-variant): orgsuite enabled, menu_enabled missing -> should NOT show entry\n";
    $navigation->entries = [];
    Server::mock('\OC\CapabilitiesManager', new CapabilitiesManager(['orgsuite' => []]));
    $listener = new StandaloneNavigationListener($session, $apps, $navigation, $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if (count($navigation->entries) !== 0) {
        throw new RuntimeException('Test (b-variant) failed: own entry shown when menu_enabled missing');
    }
    echo "  PASS: No entry registered\n";

    // Test case (b variant 2): orgsuite enabled + orgsuite capability missing -> NO entry
    echo "Test (b-variant2): orgsuite enabled, no orgsuite in capabilities -> should NOT show entry\n";
    $navigation->entries = [];
    Server::mock('\OC\CapabilitiesManager', new CapabilitiesManager([]));
    $listener = new StandaloneNavigationListener($session, $apps, $navigation, $url, $l10n);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if (count($navigation->entries) !== 0) {
        throw new RuntimeException('Test (b-variant2) failed: own entry shown when orgsuite capability missing');
    }
    echo "  PASS: No entry registered\n";

    echo "\nAll SuiteMenuCapability consumer rule tests passed for flz_akut\n";
}
