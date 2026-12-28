<?php

namespace App\Console\Commands;

use App\Models\Driver;
use App\Models\Personnel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Mientras llega el concentrado de licencias, da de alta como conductor al personal activo que aún no lo es.
 * Quedan sin tipo ni vencimiento: así se distinguen («falta registro de licencia») de los que ya tienen licencia capturada.
 */
class AddTemporaryDrivers extends Command
{
    protected $signature = 'conductores:alta-temporal
        {--sin=* : Centro de costos que no se incluye (se puede repetir)}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Da de alta como conductor, con registro de licencia pendiente, al personal activo que aún no lo es';

    public function handle(): int
    {
        $people = Personnel::where('active', true)->whereDoesntHave('drivers')->get()
            ->reject(fn (Personnel $p) => in_array((string) $p->cost_control_name, $this->option('sin'), true));

        $this->line('Personal activo que aún no es conductor: '.$people->count());
        foreach ($people->countBy(fn (Personnel $p) => $p->cost_control_name ?: '(sin centro de costos)')->sortDesc() as $center => $total) {
            $this->line("  {$total}  {$center}");
        }

        if (! $this->option('aplicar')) {
            $this->comment('Simulación: no se guardó nada. Repite con --aplicar para darlos de alta.');

            return self::SUCCESS;
        }

        DB::transaction(fn () => $people->each(fn (Personnel $p) => Driver::create([
            'personnel_id' => $p->id, 'name' => $p->full_name, 'employee_number' => $p->employee_number, 'active' => true,
        ])));
        $this->info($people->count().' conductores dados de alta con registro de licencia pendiente.');

        return self::SUCCESS;
    }
}
