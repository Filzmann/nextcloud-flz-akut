<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Service;

/**
 * Serverseitige Prüfung, dass eine zu vermittelnde Assistenz zum ASN-Team der
 * Schicht gehört. Fail closed: ohne Assistentenliste wird abgelehnt.
 */
final class AssistantTeamGuard {
    public static function assertInTeam(array $team, string $assistantUid): void {
        $uids = array_column($team['assistants'] ?? [], 'uid');
        if (!in_array($assistantUid, $uids, true)) throw new \DomainException('Assistenz gehört nicht zum ASN-Team.');
    }
}
