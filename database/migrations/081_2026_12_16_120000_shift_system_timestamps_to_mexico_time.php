<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El sistema corría en UTC y pasa a hora del centro de México (UTC-6 fijo desde 2022; todo lo guardado es de 2026).
 * Solo se recorren 6 horas las horas que puso el sistema. Las fechas y horas que captura la gente (entradas, salidas,
 * traspasos, salidas de vehículos, órdenes de trabajo, checadas, datos de SISAD) no se tocan: no se sabe cuáles se
 * dejaron con la hora UTC que sugería el formulario y cuáles se corrigieron a mano.
 */
return new class extends Migration
{
    private const SYSTEM_COLUMNS = ['created_at', 'updated_at', 'authorized_at', 'sisad_synced_at', 'legacy_imported_at', 'cancelled_at',
        'delivered_at', 'applied_at', 'recorded_at', 'failed_at'];

    public function up(): void
    {
        $this->shift('-');
    }

    public function down(): void
    {
        $this->shift('+');
    }

    private function shift(string $sign): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';
        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            if ($table === 'migrations') {
                continue;
            }
            foreach (array_intersect(self::SYSTEM_COLUMNS, Schema::getColumnListing($table)) as $column) {
                $expression = $sqlite ? "datetime(\"$column\", '{$sign}6 hours')" : ($sign === '-' ? "DATE_SUB(`$column`, INTERVAL 6 HOUR)" : "DATE_ADD(`$column`, INTERVAL 6 HOUR)");
                DB::table($table)->whereNotNull($column)->update([$column => DB::raw($expression)]);
            }
        }
    }
};
