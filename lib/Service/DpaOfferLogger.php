<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Service;

use DateTimeImmutable;
use OCA\FlzAkut\Repository\ShiftStore;

/**
 * Mitloggen von Schichtangeboten sowie Zu-/Absagen an DPA-AS mit Merkmal „D“
 * (Tabelle flz_akut_dpa_log). Fail-closed: ohne flz_dpa bzw. ohne erkanntes
 * D-Merkmal wird nichts geschrieben (Standalone bleibt der Log leer).
 */
final class DpaOfferLogger
{
    public function __construct(
        private readonly DpaDMarkService $dMark,
        private readonly ShiftStore $store,
    )
    {
    }

    /** Schichtangebot (Kontaktversuch) an eine Assistenz. */
    public function logOffer(int $shiftId, string $assistantUid, string $channel, string $outcome, string $actorUid, string $contactedAt): void
    {
        $this->log($shiftId, $assistantUid, 'offer', $channel, $outcome, $actorUid, $contactedAt);
    }

    /** Zusage/Vermittlung einer Assistenz (Zu-/Absage). */
    public function logAccept(int $shiftId, string $assistantUid, string $actorUid, string $mediatedAt): void
    {
        $this->log($shiftId, $assistantUid, 'accept', null, null, $actorUid, $mediatedAt);
    }

    private function log(int $shiftId, string $assistantUid, string $kind, ?string $channel, ?string $outcome, string $actorUid, string $occurredAt): void
    {
        if (!$this->dMark->isDMarked($assistantUid))
        {
            return;
        }
        $this->store->addDpaLog([
            'shift_id' => $shiftId,
            'assistant_uid' => $assistantUid,
            'kind' => $kind,
            'channel' => $channel,
            'outcome' => $outcome,
            'actor_uid' => $actorUid,
            'occurred_at' => (new DateTimeImmutable($occurredAt))->format(DATE_ATOM),
            'created_at' => (new DateTimeImmutable())->format(DATE_ATOM),
        ]);
    }
}
