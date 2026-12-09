<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Corre en una PC de la red interna (Programador de tareas, cada 15 min). Solo lee las checadas que el reloj deja
 * en SISAD (bd_recursos.detalle_checador) y las manda al sistema en Hostinger. Pregunta cuál es la última checada
 * recibida y reenvía desde el día anterior a esa: lo repetido se ignora allá.
 */
class AttendanceSend extends Command
{
    protected $signature = 'checador:enviar
        {--desde= : Fecha (AAAA-MM-DD) desde la que se envía. Por omisión, el día anterior a la última checada recibida}';

    protected $description = 'Envía a Hostinger las checadas del reloj que están en SISAD';

    public function handle(): int
    {
        $url = rtrim((string) config('attendance.sync_url'), '/');
        $token = (string) config('attendance.sync_token');
        if ($url === '' || $token === '') {
            $this->error('Faltan ATTENDANCE_SYNC_URL y ATTENDANCE_SYNC_TOKEN en el .env de esta PC.');

            return self::FAILURE;
        }
        $client = fn () => Http::withToken($token)->acceptJson()->timeout(60)->retry(2, 2000, throw: false);

        if ($this->option('desde')) {
            $since = Carbon::parse($this->option('desde'))->toDateString();
        } else {
            $response = $client()->get($url.'/checador/ultima');
            if (! $response->successful()) {
                $this->error('Hostinger no respondió ('.$response->status().'): '.$response->body());

                return self::FAILURE;
            }
            $last = $response->json('ultima');
            $since = $last ? Carbon::parse($last)->subDay()->toDateString() : now()->subDays(30)->toDateString();
        }

        $rows = DB::connection('sisad')->table('bd_recursos.detalle_checador')
            ->where('fecha', '>=', $since)->where('fecha', '<=', now()->toDateString())
            ->orderBy('fecha')->orderBy('hora')
            ->get(['id_empleado', 'fecha', 'hora'])
            ->map(fn ($row) => ['empleado' => (string) $row->id_empleado, 'fecha' => (string) $row->fecha, 'hora' => substr((string) $row->hora, 0, 8)]);

        $stored = 0;
        foreach ($rows->chunk(2000) as $chunk) {
            $response = $client()->post($url.'/checador/checadas', ['checadas' => $chunk->values()->all()]);
            if (! $response->successful()) {
                $this->error('Error al enviar ('.$response->status().'): '.mb_substr($response->body(), 0, 300));

                return self::FAILURE;
            }
            $stored += (int) $response->json('stored');
        }

        $this->info($rows->count().' checadas leídas desde el '.$since.'; '.$stored.' nuevas guardadas en Hostinger.');

        return self::SUCCESS;
    }
}
