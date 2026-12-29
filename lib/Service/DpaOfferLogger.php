<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Service;

use DateTimeImmutable;
use OCA\FlzAkut\Repository\ShiftStore;
use OCA\FlzAkut\Vendor\Filzmann\Shared\Dpa\V1\DpaDMarkClient;
use OCA\FlzAkut\Vendor\Filzmann\Shared\Capacity\V1\CapacityQueryClient;

/**
 * Mitloggen von Schichtangeboten sowie Zu-/Absagen an DPA-AS mit Merkmal „D“
 * (Tabelle flz_akut_dpa_log). Fail-closed: ohne flz_dpa bzw. ohne erkanntes
 * D-Merkmal wird nichts geschrieben (Standalone bleibt der Log leer).
 */
final class DpaOfferLogger
{
    public function __construct(
        private readonly DpaDMarkClient $dMark,
        private readonly ShiftStore $store,
        private readonly CapacityQueryClient $capacityCheck,
    )
    {
    }

    /** Schichtangebot (Kontaktversuch) an eine Assistenz. */
    public function logOffer(int $shiftId, string $assistantUid, string $channel, string $outcome, string $actorUid, string $contactedAt, string $startsAt, string $endsAt): void
    {
        $this->log($shiftId, $assistantUid, 'offer', $channel, $outcome, $actorUid, $contactedAt, $startsAt, $endsAt);
    }

    /** Zusage/Vermittlung einer Assistenz (Zu-/Absage). */
    public function logAccept(int $shiftId, string $assistantUid, string $actorUid, string $mediatedAt, string $startsAt, string $endsAt): void
    {
        $this->log($shiftId, $assistantUid, 'accept', null, null, $actorUid, $mediatedAt, $startsAt, $endsAt);
    }

    private function log(int $shiftId, string $assistantUid, string $kind, ?string $channel, ?string $outcome, string $actorUid, string $occurredAt, string $startsAt, string $endsAt): void
    {
        if (!$this->dMark->isDMarked($assistantUid))
        {
            return;
        }
        // Korrelation mit den deklarierten Arbeitskapazitäten (flz_kapazitaet V1, fail-closed).
        $capacityCheck = $this->capacityCheck->check($assistantUid, new DateTimeImmutable($startsAt), new DateTimeImmutable($endsAt));
        $this->store->addDpaLog([
            'shift_id' => $shiftId,
            'assistant_uid' => $assistantUid,
            'kind' => $kind,
            'channel' => $channel,
            'outcome' => $outcome,
            'actor_uid' => $actorUid,
            'occurred_at' => (new DateTimeImmutable($occurredAt))->format(DATE_ATOM),
            'created_at' => (new DateTimeImmutable())->format(DATE_ATOM),
            'capacity_check' => $capacityCheck,
            'capacity_hundredths' => $this->dMark->capacityFor($assistantUid),
        ]);
    }
}
