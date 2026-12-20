<?php

declare(strict_types=1);

namespace OCP\AppFramework {
    if (!class_exists(Controller::class, false)) {
        class Controller { public function __construct(string $appName, \OCP\IRequest $request) {} }
    }
    if (!class_exists(Http::class, false)) {
        final class Http {
            public const STATUS_BAD_REQUEST = 400;
            public const STATUS_FORBIDDEN = 403;
            public const STATUS_INTERNAL_SERVER_ERROR = 500;
        }
    }
}

namespace OCP\AppFramework\Http {
    if (!class_exists(JSONResponse::class, false)) {
        final class JSONResponse {
            public function __construct(public array $data = [], public int $status = 200) {}
            public function getData(): array { return $this->data; }
            public function getStatus(): int { return $this->status; }
        }
    }
}

namespace OCP {
    if (!interface_exists(IRequest::class, false)) {
        interface IRequest {}
    }
    if (!interface_exists(IUserSession::class, false)) {
        interface IUserSession { public function getUser(); }
    }
    if (!interface_exists(IGroupManager::class, false)) {
        interface IGroupManager { public function isAdmin($uid); }
    }
    if (!interface_exists(IL10N::class, false)) {
        interface IL10N { public function t(string $text, array $parameters = []): string; }
    }
}

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class, false)) {
        interface LoggerInterface { public function error(string|\Stringable $message, array $context = []): void; }
    }
}

namespace OCA\FlzAkut\AppInfo {
    if (!class_exists(Application::class, false)) {
        final class Application { public const APP_ID = 'flz_akut'; }
    }
}

namespace OCA\FlzAkut\Service {
    if (!class_exists(AkutDemoPackService::class, false)) {
        class AkutDemoPackService {
            public int $installCalls = 0;
            public int $cleanupCalls = 0;
            public bool $throwOnInstall = false;
            public bool $throwOnCleanup = false;
            public function install(): array {
                $this->installCalls++;
                if ($this->throwOnInstall) {
                    throw new \RuntimeException('SQL password=synthetic-secret');
                }
                return ['accounts' => ['createdUsers' => 1, 'reusedUsers' => 0, 'createdGroups' => 1], 'shifts' => [1, 2, 3]];
            }
            public function cleanup(): array {
                $this->cleanupCalls++;
                if ($this->throwOnCleanup) {
                    throw new \RuntimeException('SQL password=synthetic-secret');
                }
                return ['deletedShifts' => 3, 'deletedUsers' => 1, 'deletedGroups' => 1, 'keptGroups' => []];
            }
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzAkut\Controller\DemoAdminController;
    use OCA\FlzAkut\Service\AkutDemoPackService;
    use OCP\IGroupManager;
    use OCP\IRequest;
    use OCP\IUserSession;
    use Psr\Log\LoggerInterface;

    $request = new class implements IRequest {};
    $session = new class implements IUserSession {
        public function getUser(): object {
            return new class {
                public function getUID(): string { return 'admin-test'; }
            };
        }
    };
    $groups = new class implements IGroupManager {
        public bool $admin = true;
        public function isAdmin($uid): bool { return $this->admin && $uid === 'admin-test'; }
    };
    $logger = new class implements LoggerInterface {
        public array $errors = [];
        public function error(string|\Stringable $message, array $context = []): void {
            $this->errors[] = compact('message', 'context');
        }
    };
    $demoPack = new AkutDemoPackService();
    $controller = new DemoAdminController($request, $session, $groups, $demoPack, $logger);

    // 400: unbestätigt, keine Mutation
    $unconfirmed = $controller->install(false);
    if ($unconfirmed->getStatus() !== 400 || $demoPack->installCalls !== 0) {
        throw new RuntimeException('Eine unbestätigte Demo-Installation muss ohne Mutation mit HTTP 400 abgewiesen werden.');
    }
    $unconfirmedCleanup = $controller->cleanup(false);
    if ($unconfirmedCleanup->getStatus() !== 400 || $demoPack->cleanupCalls !== 0) {
        throw new RuntimeException('Ein unbestätigtes Demo-Cleanup muss ohne Mutation mit HTTP 400 abgewiesen werden.');
    }

    // 200: bestätigt als Admin
    $confirmed = $controller->install(true);
    if ($confirmed->getStatus() !== 200 || $demoPack->installCalls !== 1 || ($confirmed->getData()['result']['shifts'] ?? []) !== [1, 2, 3]) {
        throw new RuntimeException('Eine bestätigte Admin-Installation muss den Demo-Pack genau einmal ausführen.');
    }
    $cleaned = $controller->cleanup(true);
    if ($cleaned->getStatus() !== 200 || $demoPack->cleanupCalls !== 1 || ($cleaned->getData()['result']['deletedUsers'] ?? 0) !== 1) {
        throw new RuntimeException('Ein bestätigtes Admin-Cleanup muss den Demo-Pack genau einmal ausführen.');
    }

    // 400: manipulierte Confirmation-Werte dürfen nicht durchgehen
    foreach (['true', '1', 1, null, 'yes'] as $manipulatedConfirmation) {
        $manipulated = $controller->install($manipulatedConfirmation);
        if ($manipulated->getStatus() !== 400 || $demoPack->installCalls !== 1) {
            throw new RuntimeException('Nur das JSON-Boolean true darf die Demo-Installation bestätigen.');
        }
        $manipulatedCleanup = $controller->cleanup($manipulatedConfirmation);
        if ($manipulatedCleanup->getStatus() !== 400 || $demoPack->cleanupCalls !== 1) {
            throw new RuntimeException('Nur das JSON-Boolean true darf das Demo-Cleanup bestätigen.');
        }
    }

    // 403: Nicht-Admin, keine Mutation — auch nicht bei bestätigter Anfrage
    $groups->admin = false;
    $forbidden = $controller->install(true);
    if ($forbidden->getStatus() !== 403 || $demoPack->installCalls !== 1) {
        throw new RuntimeException('Eine bestätigte Nicht-Admin-Installation muss ohne Mutation mit HTTP 403 abgewiesen werden.');
    }
    $forbiddenCleanup = $controller->cleanup(true);
    if ($forbiddenCleanup->getStatus() !== 403 || $demoPack->cleanupCalls !== 1) {
        throw new RuntimeException('Ein bestätigtes Nicht-Admin-Cleanup muss ohne Mutation mit HTTP 403 abgewiesen werden.');
    }
    // 403 vor 400: auch unbestätigte Nicht-Admin-Anfragen sind 403
    $forbiddenUnconfirmed = $controller->install(false);
    if ($forbiddenUnconfirmed->getStatus() !== 403 || $demoPack->installCalls !== 1) {
        throw new RuntimeException('Die Admin-Prüfung muss vor der Confirm-Prüfung erfolgen (403 vor 400).');
    }

    // 500: interne Fehler ohne technische Details in der Antwort, nur im Log
    $groups->admin = true;
    $demoPack->throwOnInstall = true;
    $failed = $controller->install(true);
    if ($failed->getStatus() !== 500 || ($failed->getData()['error'] ?? '') !== 'Demo-Daten konnten nicht installiert werden.') {
        throw new RuntimeException('Interne Demo-Fehler müssen ohne technische Details als generische HTTP-500-Antwort erscheinen.');
    }
    if (str_contains(json_encode($failed->getData()), 'synthetic-secret') || count($logger->errors) !== 1) {
        throw new RuntimeException('Interne Fehlermeldungen dürfen nur im Serverlog und nie in der API-Antwort landen.');
    }
    $demoPack->throwOnInstall = false;
    $demoPack->throwOnCleanup = true;
    $failedCleanup = $controller->cleanup(true);
    if ($failedCleanup->getStatus() !== 500 || ($failedCleanup->getData()['error'] ?? '') !== 'Demo-Daten konnten nicht entfernt werden.') {
        throw new RuntimeException('Interne Cleanup-Fehler müssen ohne technische Details als generische HTTP-500-Antwort erscheinen.');
    }
    if (str_contains(json_encode($failedCleanup->getData()), 'synthetic-secret')) {
        throw new RuntimeException('Interne Fehlermeldungen dürfen nie in der API-Antwort landen.');
    }

    echo 'FlzAkut demo admin controller tests passed' . PHP_EOL;
}
