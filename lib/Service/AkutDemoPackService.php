<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Service;

use DateTimeImmutable;
use DateTimeZone;
use OCA\FlzAkut\AppInfo\Application;
use OCA\FlzAkut\Repository\ShiftStore;
use OCA\FlzAkut\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\FlzAkut\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
use OCP\IAppConfig;

/**
 * Zweck: Installiert den synthetischen Demo-Content der Akutschichtvermittlung (ein Demokonto und
 * markierte Demo-Schichten im Demo-Büro) und räumt ihn vollständig wieder auf.
 * Vertrag: Bestehende fremde Konten und read-only LDAP-Gruppen werden vom Provisioning-Preflight
 * vor jeder Änderung abgewiesen; Demo-Schichten sind ausschließlich über den Marker
 * (created_by = Demokonto UND source_template_key = DEMO_MARKER) identifizierbar.
 * Demo-Content-Vertrag V1 (DC-01): install()/cleanup() wirken ausschließlich auf app-eigene Daten und
 * die über die gemeinsame Suite-Demokonto-Registry registrierten Demokonten; setActive() setzt nur
 * den app-eigenen AppConfig-Status.
 */
final class AkutDemoPackService implements DemoContentPackInterface {
    public const PACK_ID = 'flz-akut-demo';
    public const DEMO_ACCOUNT_UID = 'flz-demo-akut-bo';
    // Reale Rollengruppe statt Demo-Gruppe, damit sie produktiv weiterverwendet wird.
    public const DEMO_GROUP = 'Buero';
    public const DEMO_MARKER = 'flz-akut-demo';
    private const ACTIVE_KEY = 'demo_content_active';
    private const DEMO_BUREAU_KEY = 'demo-buero';
    private const DEMO_TEAM_CODE = 'DEMO';
    private const RETENTION_DAYS = 180;

    public function __construct(
        private DemoAccountProvisioningService $accounts,
        private ShiftStore $shifts,
        private IAppConfig $config,
    ) {}

    public function packId(): string {
        return self::PACK_ID;
    }

    /**
     * @return array{accounts:array{createdUsers:int,reusedUsers:int,createdGroups:int},shifts:list<int>}
     */
    public function install(): array {
        $accounts = $this->accounts->provision(self::PACK_ID, [
            [
                'uid' => self::DEMO_ACCOUNT_UID,
                'displayName' => 'Demo Büroorganisation (Akut)',
                'groups' => [self::DEMO_GROUP],
            ],
        ]);
        $shiftIds = $this->createDemoShifts();
        $this->setActive(true);
        return ['accounts' => $accounts, 'shifts' => $shiftIds];
    }

    /**
     * Entfernt die app-eigenen Demo-Schichten (inkl. Kontakte/Audit) und ruft das Cleanup der
     * registrierten Demokonten/Demo-Gruppen des Packs auf. Idempotent; Fremddaten werden weder hier
     * noch im Provisioning-Service angefasst.
     *
     * @return array{deletedShifts:int,deletedUsers:int,deletedGroups:int,keptGroups:list<string>}
     */
    public function cleanup(): array {
        $ids = $this->shifts->listDemoShiftIds(self::DEMO_ACCOUNT_UID, self::DEMO_MARKER);
        $deletedShifts = $this->shifts->deleteShiftsWithDependents($ids);
        $accounts = $this->accounts->cleanup(self::PACK_ID);
        $this->setActive(false);
        return ['deletedShifts' => $deletedShifts] + $accounts;
    }

    public function isActive(): bool {
        return $this->config->getValueBool(Application::APP_ID, self::ACTIVE_KEY, false);
    }

    public function setActive(bool $active): void {
        $this->config->setValueBool(Application::APP_ID, self::ACTIVE_KEY, $active);
    }

    /** @return list<int> */
    private function createDemoShifts(): array {
        $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $slots = [
            ['08:00', '12:00', 'open', null],
            ['12:00', '16:00', 'mediated', '2026-01-01T11:30:00+00:00'],
            ['16:00', '20:00', 'open', null],
        ];
        $ids = [];
        foreach ($slots as [$start, $end, $state, $mediatedAt]) {
            $startsAt = $today->modify($start . ' UTC');
            $endsAt = $today->modify($end . ' UTC');
            $shift = $this->shifts->insert([
                'team_code' => self::DEMO_TEAM_CODE,
                'bureau_key' => self::DEMO_BUREAU_KEY,
                'starts_at' => $startsAt->format(DATE_ATOM),
                'ends_at' => $endsAt->format(DATE_ATOM),
                'state' => $state,
                'assigned_uid' => $state === 'mediated' ? self::DEMO_ACCOUNT_UID : null,
                'comment' => 'Synthetische Demo-Schicht (Demo-Pack flz-akut-demo)',
                'source_template_key' => self::DEMO_MARKER,
                'parent_shift_id' => null,
                'ma_label' => $state === 'mediated' ? 'Demo MA' : null,
                'mediated_at' => $mediatedAt,
                'informed_asn' => $state === 'mediated',
                'hycare_at' => null,
                'hycare_by' => null,
                'paper_at' => null,
                'paper_by' => null,
                'created_by' => self::DEMO_ACCOUNT_UID,
                'expires_at' => $endsAt->modify('+' . self::RETENTION_DAYS . ' days')->format(DATE_ATOM),
            ]);
            $this->shifts->addAudit([
                'shift_id' => $shift['id'],
                'action' => 'created',
                'actor_uid' => self::DEMO_ACCOUNT_UID,
                'occurred_at' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM),
            ]);
            if ($state === 'mediated') {
                $this->shifts->addContact([
                    'shift_id' => $shift['id'],
                    'assistant_uid' => self::DEMO_ACCOUNT_UID,
                    'channel' => 'phone',
                    'outcome' => 'reached',
                    'actor_uid' => self::DEMO_ACCOUNT_UID,
                    'contacted_at' => $mediatedAt,
                    'reason' => null,
                    'note' => 'Synthetischer Demo-Kontaktversuch',
                ]);
            }
            $ids[] = $shift['id'];
        }
        return $ids;
    }
}
