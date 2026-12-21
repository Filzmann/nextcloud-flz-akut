<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Additiv: Kapazitäts-Korrelation im DPA-Angebots-Log — capacity_check
 * (within|partial|outside|unknown) und deklarierte Absicherung
 * capacity_hundredths (nullable).
 */
final class Version000003Date20261222 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();
        if ($schema->hasTable('flz_akut_dpa_log')) {
            $t = $schema->getTable('flz_akut_dpa_log');
            if (!$t->hasColumn('capacity_check')) {
                $t->addColumn('capacity_check', Types::STRING, ['length'=>16,'notnull'=>false]);
            }
            if (!$t->hasColumn('capacity_hundredths')) {
                $t->addColumn('capacity_hundredths', Types::INTEGER, ['notnull'=>false,'unsigned'=>true]);
            }
        }
        return $schema;
    }
}
