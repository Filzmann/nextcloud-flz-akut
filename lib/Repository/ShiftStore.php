<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Repository;

interface ShiftStore {
    /** Execute the whole mutation atomically, serializing changes to an existing shift. */
    public function atomic(?int $shiftId, callable $operation): array;
    public function insert(array $shift): array;
    public function get(int $id): ?array;
    public function update(int $id, array $changes): array;
    public function addContact(array $attempt): array;
    /** DPA-Angebots-Log (nur D-markierte AS): additives Logging, Tabelle flz_akut_dpa_log. */
    public function addDpaLog(array $entry): array;
    /** @return list<array> DPA-Log-Einträge einer Schicht in Erfassungsreihenfolge */
    public function listDpaLogForShift(int $shiftId): array;
    /** @return list<array> DPA-Log-Einträge einer Assistenz über alle Schichten */
    public function listDpaLogForAssistant(string $assistantUid): array;
    /** @param list<int> $shiftIds @return list<array> */
    public function listContactsForShifts(array $shiftIds): array;
    public function addAudit(array $event): void;
    /** @param list<string> $bureauKeys */
    public function listForBureaux(array $bureauKeys): array;
    public function deleteExpired(string $cutoff): int;
    public function retentionCandidates(string $evaluatedAt, int $limit): array;
    /** @return list<int> IDs der Schichten, die exakt diesem Akteur UND Demo-Marker zugeordnet sind (additiv, Demo-Pack). */
    public function listDemoShiftIds(string $createdBy, string $demoMarker): array;
    /** Löscht Schichten samt zugehöriger Kontakt- und Audit-Einträge; @param list<int> $ids @return int Anzahl gelöschter Schichten (additiv, Demo-Pack). */
    public function deleteShiftsWithDependents(array $ids): int;
}
