<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Tests\Support;

use OCA\FlzAkut\Repository\ShiftStore;

final class InMemoryShiftStore implements ShiftStore {
    public array $shifts = [];
    public array $contacts = [];
    public array $audit = [];
    private int $nextId = 1;
    public bool $failAudit = false;

    // Zeitzone ist im Test fixiert (Produktion liest sie aus den Nextcloud-Systemeinstellungen)
    public function __construct(private string $officeDayStart = '06:00', private string $timezone = 'Europe/Berlin') {}

    public function atomic(?int $shiftId, callable $operation): array
    {
        $snapshot = [$this->shifts, $this->contacts, $this->audit, $this->nextId];
        try
        {
            return $operation();
        }
        catch (\Throwable $exception)
        {
            [$this->shifts, $this->contacts, $this->audit, $this->nextId] = $snapshot;
            throw $exception;
        }
    }

    public function insert(array $shift): array { $shift['id'] = $this->nextId++; return $this->shifts[$shift['id']] = $shift; }
    public function get(int $id): ?array { return $this->shifts[$id] ?? null; }
    public function update(int $id, array $changes): array { return $this->shifts[$id] = array_replace($this->shifts[$id], $changes); }
    public function addContact(array $attempt): array { $attempt['id'] = count($this->contacts) + 1; $this->contacts[] = $attempt; return $attempt; }
    public array $dpaLog = [];
    public function addDpaLog(array $entry): array { $entry['id'] = count($this->dpaLog) + 1; $this->dpaLog[] = $entry; return $entry; }
    public function listDpaLogForShift(int $shiftId): array { return array_values(array_filter($this->dpaLog, static fn(array $e): bool => (int)$e['shift_id'] === $shiftId)); }
    public function listDpaLogForAssistant(string $assistantUid): array { return array_values(array_filter($this->dpaLog, static fn(array $e): bool => (string)$e['assistant_uid'] === $assistantUid)); }
    public function addAudit(array $event): void
    {
        if ($this->failAudit)
        {
            throw new \RuntimeException('Synthetic audit failure.');
        }
        $this->audit[] = $event;
    }
    public function listContactsForShifts(array $shiftIds): array { return array_values(array_filter($this->contacts, static fn(array $c): bool => in_array((int)$c['shift_id'], $shiftIds, true))); }
    public function listForBureaux(array $bureauKeys): array { $dayStart = new \DateTimeImmutable('today ' . $this->officeDayStart, new \DateTimeZone($this->timezone)); return array_values(array_filter($this->shifts, static fn(array $s): bool => in_array($s['bureau_key'], $bureauKeys, true) && ($s['state'] ?? '') !== 'split' && new \DateTimeImmutable((string)$s['starts_at']) >= $dayStart)); }
    public function deleteExpired(string $cutoff): int { return 0; }
    public function retentionCandidates(string $evaluatedAt, int $limit): array { return []; }
    public function listDemoShiftIds(string $createdBy, string $demoMarker): array {
        if ($createdBy === '' || $demoMarker === '') return [];
        return array_values(array_map('intval', array_keys(array_filter($this->shifts, static fn(array $s): bool => ($s['created_by'] ?? '') === $createdBy && ($s['source_template_key'] ?? '') === $demoMarker))));
    }
    public function deleteShiftsWithDependents(array $ids): int {
        $ids = array_map('intval', $ids);
        $count = 0;
        foreach ($ids as $id) {
            if (!isset($this->shifts[$id])) continue;
            unset($this->shifts[$id]);
            $count++;
        }
        $this->contacts = array_values(array_filter($this->contacts, static fn(array $c): bool => !in_array((int)$c['shift_id'], $ids, true)));
        $this->audit = array_values(array_filter($this->audit, static fn(array $a): bool => !in_array((int)($a['shift_id'] ?? -1), $ids, true)));
        return $count;
    }
}
