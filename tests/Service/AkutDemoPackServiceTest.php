<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IAppConfig::class, false)) {
        interface IAppConfig {
            public function getValueString(string $app, string $key, string $default = ''): string;
            public function setValueString(string $app, string $key, string $value): void;
            public function deleteKey(string $app, string $key): void;
            public function getValueBool(string $app, string $key, bool $default = false): bool;
            public function setValueBool(string $app, string $key, bool $value): void;
        }
    }
    if (!interface_exists(IUser::class, false)) {
        interface IUser {
            public function getUID(): string;
            public function getBackendClassName(): string;
            public function canChangePassword(): bool;
            public function canChangeDisplayName(): bool;
            public function setPassword(string $password): bool;
            public function setDisplayName(string $displayName): void;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IUserManager::class, false)) {
        interface IUserManager {
            public function get(string $userId): ?IUser;
            public function createUser(string $uid, string $password): ?IUser;
        }
    }
    if (!interface_exists(IGroup::class, false)) {
        interface IGroup {
            public function getGID(): string;
            public function canAddUser(): bool;
            public function canRemoveUser(): bool;
            public function addUser(IUser $user): void;
            public function removeUser(IUser $user): void;
            public function inGroup(IUser $user): bool;
            public function getUsers(): array;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IGroupManager::class, false)) {
        interface IGroupManager {
            public function get(string $gid): ?IGroup;
            public function createGroup(string $gid): ?IGroup;
        }
    }
}

namespace OCA\FlzAkut\AppInfo {
    if (!class_exists(Application::class, false)) {
        final class Application { public const APP_ID = 'flz_akut'; }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzAkut\Service\AkutDemoPackService;
    use OCA\FlzAkut\Tests\Support\InMemoryShiftStore;
    use OCA\FlzAkut\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
    use OCA\FlzAkut\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
    use OCP\IAppConfig;
    use OCP\IGroup;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserManager;

    final class FakeAppConfig implements IAppConfig {
        /** @var array<string, array<string, mixed>> */
        public array $values = [];
        public function getValueString(string $app, string $key, string $default = ''): string {
            return (string)($this->values[$app][$key] ?? $default);
        }
        public function setValueString(string $app, string $key, string $value): void {
            $this->values[$app][$key] = $value;
        }
        public function deleteKey(string $app, string $key): void {
            unset($this->values[$app][$key]);
        }
        public function getValueBool(string $app, string $key, bool $default = false): bool {
            return (bool)($this->values[$app][$key] ?? $default);
        }
        public function setValueBool(string $app, string $key, bool $value): void {
            $this->values[$app][$key] = $value;
        }
    }

    final class FakeUser implements IUser {
        public bool $deleted = false;
        public function __construct(public string $uid) {}
        public function getUID(): string { return $this->uid; }
        public function getBackendClassName(): string { return 'Database'; }
        public function canChangePassword(): bool { return true; }
        public function canChangeDisplayName(): bool { return true; }
        public function setPassword(string $password): bool { return true; }
        public function setDisplayName(string $displayName): void {}
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class FakeUserManager implements IUserManager {
        /** @var array<string, FakeUser> */
        public array $users = [];
        public function get(string $userId): ?IUser {
            $user = $this->users[$userId] ?? null;
            return $user === null || $user->deleted ? null : $user;
        }
        public function createUser(string $uid, string $password): ?IUser {
            $user = new FakeUser($uid);
            $this->users[$uid] = $user;
            return $user;
        }
    }

    final class FakeGroup implements IGroup {
        /** @var array<string, IUser> */
        public array $members = [];
        public bool $deleted = false;
        public function __construct(public string $gid) {}
        public function getGID(): string { return $this->gid; }
        public function canAddUser(): bool { return true; }
        public function canRemoveUser(): bool { return true; }
        public function addUser(IUser $user): void { $this->members[$user->getUID()] = $user; }
        public function removeUser(IUser $user): void { unset($this->members[$user->getUID()]); }
        public function inGroup(IUser $user): bool { return isset($this->members[$user->getUID()]); }
        public function getUsers(): array { return array_values($this->members); }
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class FakeGroupManager implements IGroupManager {
        /** @var array<string, FakeGroup> */
        public array $groups = [];
        public function get(string $gid): ?IGroup {
            $group = $this->groups[$gid] ?? null;
            return $group === null || $group->deleted ? null : $group;
        }
        public function createGroup(string $gid): ?IGroup {
            $group = new FakeGroup($gid);
            $this->groups[$gid] = $group;
            return $group;
        }
    }

    $config = new FakeAppConfig();
    $users = new FakeUserManager();
    $groups = new FakeGroupManager();
    // Fremde Daten, die der Demo-Pack niemals anrühren darf.
    $foreignUser = $users->createUser('real-user', 'secret');
    $foreignGroup = $groups->createGroup('fremde-gruppe');
    $foreignGroup->addUser($foreignUser);

    $store = new InMemoryShiftStore();
    // Fremde Schicht eines echten Akteurs (ohne Demo-Marker) darf nicht angefasst werden.
    $store->insert([
        'team_code' => 'A', 'bureau_key' => 'buero-mitte', 'starts_at' => '2026-12-20T08:00:00+00:00',
        'ends_at' => '2026-12-20T12:00:00+00:00', 'state' => 'open', 'assigned_uid' => null,
        'comment' => 'Echte Schicht', 'source_template_key' => null, 'parent_shift_id' => null,
        'ma_label' => null, 'mediated_at' => null, 'informed_asn' => false, 'hycare_at' => null,
        'hycare_by' => null, 'paper_at' => null, 'paper_by' => null, 'created_by' => 'real-user',
        'expires_at' => '2027-06-20T12:00:00+00:00',
    ]);

    $pack = new AkutDemoPackService(
        new DemoAccountProvisioningService($users, $groups, $config),
        $store,
        $config,
    );

    if (!$pack instanceof DemoContentPackInterface) {
        throw new RuntimeException('AkutDemoPackService muss den gemeinsamen Demo-Content-Vertrag V1 implementieren.');
    }
    if ($pack->packId() !== 'flz-akut-demo') {
        throw new RuntimeException('Die Pack-ID muss stabil "flz-akut-demo" sein.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Ohne Installation darf der Demo-Content nicht aktiv gemeldet werden.');
    }

    $pack->setActive(true);
    if (!$pack->isActive() || $config->getValueBool('flz_akut', 'demo_content_active', false) !== true) {
        throw new RuntimeException('setActive(true) muss den app-eigenen AppConfig-Status setzen.');
    }
    $pack->setActive(false);
    if ($pack->isActive()) {
        throw new RuntimeException('setActive(false) muss den app-eigenen AppConfig-Status zuruecksetzen.');
    }

    $installed = $pack->install();
    if (($installed['accounts']['createdUsers'] ?? 0) < 1) {
        throw new RuntimeException('install() muss mindestens ein Demokonto provisionieren.');
    }
    if ($users->get('flz-demo-akut-bo') === null) {
        throw new RuntimeException('Demokonto flz-demo-akut-bo fehlt nach der Installation.');
    }
    $demoShiftIds = $store->listDemoShiftIds('flz-demo-akut-bo', 'flz-akut-demo');
    if (count($demoShiftIds) < 2) {
        throw new RuntimeException('install() muss mindestens zwei synthetische Demo-Schichten anlegen.');
    }
    foreach ($demoShiftIds as $id) {
        $shift = $store->get($id);
        if (($shift['created_by'] ?? '') !== 'flz-demo-akut-bo' || ($shift['source_template_key'] ?? '') !== 'flz-akut-demo') {
            throw new RuntimeException('Demo-Schichten müssen den Demo-Marker tragen.');
        }
    }
    if (!$pack->isActive()) {
        throw new RuntimeException('Nach install() muss der Demo-Content aktiv gemeldet werden.');
    }

    // Erneute Installation ist idempotent: kein weiteres Demokonto wird angelegt.
    $reinstalled = $pack->install();
    if (($reinstalled['accounts']['createdUsers'] ?? 1) !== 0 || ($reinstalled['accounts']['reusedUsers'] ?? 0) < 1) {
        throw new RuntimeException('Eine wiederholte install() muss bestehende Demokonten wiederverwenden.');
    }

    $cleaned = $pack->cleanup();
    if (($cleaned['deletedShifts'] ?? 0) < 2) {
        throw new RuntimeException('cleanup() muss alle Demo-Schichten entfernen.');
    }
    if (($cleaned['deletedUsers'] ?? 0) !== 1) {
        throw new RuntimeException('cleanup() muss das Demokonto entfernen.');
    }
    if ($users->get('flz-demo-akut-bo') !== null) {
        throw new RuntimeException('Demokonto flz-demo-akut-bo wurde nicht entfernt.');
    }
    if ($store->listDemoShiftIds('flz-demo-akut-bo', 'flz-akut-demo') !== []) {
        throw new RuntimeException('Nach cleanup() duerfen keine Demo-Schichten mehr existieren.');
    }
    if (count($store->shifts) !== 1) {
        throw new RuntimeException('Die fremde Schicht darf durch das Cleanup niemals entfernt werden.');
    }
    if ($users->get('real-user') === null || $foreignUser->deleted) {
        throw new RuntimeException('Fremde Konten duerfen durch das Cleanup niemals entfernt werden.');
    }
    if ($groups->get('fremde-gruppe') === null || $foreignGroup->deleted || !$foreignGroup->inGroup($foreignUser)) {
        throw new RuntimeException('Fremde Gruppen duerfen durch das Cleanup niemals entfernt oder geleert werden.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Nach cleanup() darf der Demo-Content nicht mehr aktiv gemeldet werden.');
    }

    $again = $pack->cleanup();
    if (($again['deletedShifts'] ?? 1) !== 0 || ($again['deletedUsers'] ?? 1) !== 0) {
        throw new RuntimeException('Ein wiederholtes cleanup() muss idempotent sein und nichts weiter entfernen.');
    }
    if (count($store->shifts) !== 1 || $users->get('real-user') === null || $groups->get('fremde-gruppe') === null) {
        throw new RuntimeException('Auch das idempotente Cleanup darf Fremddaten nicht beruehren.');
    }

    echo 'FlzAkut demo pack service tests passed' . PHP_EOL;
}
