<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * DPA-Angebots-Log (Merkmal „D“): flz_akut_dpa_log protokolliert jedes
 * Schichtangebot (Kontaktversuch inkl. Zu-/Absage als outcome) und jede
 * Zusage/Vermittlung an eine D-markierte Assistenz. Die Einträge werden mit
 * der Schicht gelöscht (deleteExpired/deleteShiftsWithDependents).
 */
final class Version000002Date20261221 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        if (!$schema->hasTable('flz_akut_dpa_log')) {
            $t = $schema->createTable('flz_akut_dpa_log');
            $t->addColumn('id', Types::BIGINT, ['autoincrement'=>true,'notnull'=>true,'unsigned'=>true]);
            $t->addColumn('shift_id', Types::BIGINT, ['notnull'=>true,'unsigned'=>true]);
            $t->addColumn('assistant_uid', Types::STRING, ['length'=>255,'notnull'=>true]);
            $t->addColumn('kind', Types::STRING, ['length'=>16,'notnull'=>true]); // offer|accept
            $t->addColumn('channel', Types::STRING, ['length'=>16,'notnull'=>false]);
            $t->addColumn('outcome', Types::STRING, ['length'=>16,'notnull'=>false]);
            $t->addColumn('actor_uid', Types::STRING, ['length'=>255,'notnull'=>true]);
            $t->addColumn('occurred_at', Types::DATETIME_IMMUTABLE, ['notnull'=>true]);
            $t->addColumn('created_at', Types::DATETIME_IMMUTABLE, ['notnull'=>true]);
            $t->setPrimaryKey(['id']);
            $t->addIndex(['shift_id'],'flz_akut_dpa_log_shift');
            $t->addIndex(['assistant_uid'],'flz_akut_dpa_log_as');
        }
        return $schema;
    }
}
