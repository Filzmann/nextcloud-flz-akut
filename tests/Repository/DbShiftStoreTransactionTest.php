<?php

declare(strict_types=1);

namespace OCP
{
    interface IDBConnection
    {
        public function beginTransaction(): void;
        public function commit(): void;
        public function rollBack(): void;
        public function getQueryBuilder(): object;
    }
}

namespace OCP\DB\QueryBuilder
{
    interface IQueryBuilder
    {
        public const PARAM_INT = 1;
    }
}

namespace
{
    require_once dirname(__DIR__) . '/bootstrap.php';

    $db = new class implements \OCP\IDBConnection
    {
        public array $events = [];
        public function beginTransaction(): void { $this->events[] = 'begin'; }
        public function commit(): void { $this->events[] = 'commit'; }
        public function rollBack(): void { $this->events[] = 'rollback'; }
        public function getQueryBuilder(): object
        {
            return new class($this)
            {
                public function __construct(private object $db) {}
                public function update(string $table): self
                {
                    if ($table !== 'flz_akut_shifts') throw new RuntimeException('Falsche Sperrtabelle.');
                    return $this;
                }
                public function createNamedParameter(int $id, int $type): int
                {
                    if ($id !== 17 || $type !== 1) throw new RuntimeException('Sperre braucht gebundene Schicht-ID.');
                    return $id;
                }
                public function set(string $column, int $value): self { return $this; }
                public function expr(): self { return $this; }
                public function eq(string $column, int $value): string { return 'id=17'; }
                public function where(string $condition): self { return $this; }
                public function executeStatement(): void { $this->db->events[] = 'lock'; }
            };
        }
    };
    $store = (new ReflectionClass(\OCA\FlzAkut\Repository\DbShiftStore::class))->newInstanceWithoutConstructor();
    (new ReflectionProperty($store, 'db'))->setValue($store, $db);
    $result = $store->atomic(17, static function () use ($db): array
    {
        if ($db->events !== ['begin', 'lock'])
        {
            throw new RuntimeException('Die Sperre muss vor fachlichem Lesen und Schreiben stehen.');
        }
        $db->events[] = 'mutation';
        return ['saved' => true];
    });
    if ($result !== ['saved' => true] || $db->events !== ['begin', 'lock', 'mutation', 'commit'])
    {
        throw new RuntimeException('Atomarer Erfolg muss das Ergebnis nach Commit liefern.');
    }
    $db->events = [];
    $failure = new RuntimeException('Synthetic storage failure.');
    try
    {
        $store->atomic(17, static fn(): array => throw $failure);
        throw new LogicException('Speicherfehler muss weitergegeben werden.');
    }
    catch (RuntimeException $exception)
    {
        if ($exception !== $failure) throw $exception;
    }
    if ($db->events !== ['begin', 'lock', 'rollback'])
    {
        throw new RuntimeException('Fehler darf keinen Commit auslösen und muss zurückrollen.');
    }
    echo "flz_akut DB transaction boundary tests passed\n";
}
