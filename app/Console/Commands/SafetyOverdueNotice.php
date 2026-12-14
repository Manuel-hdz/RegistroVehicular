<?php

namespace App\Console\Commands;

use App\Mail\SafetyOverdueMail;
use App\Models\SafetyAction;
use App\Models\SafetyFinding;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/** Lo ejecuta cada lunes .github/workflows/aviso-seguridad.yml. */
class SafetyOverdueNotice extends Command
{
    protected $signature = 'seguridad:avisar-vencidos';

    protected $description = 'Envía por correo las anomalías y acciones de seguridad vencidas (a SAFETY_NOTICE_TO)';

    public function handle(): int
    {
        $to = array_values(array_filter(array_map('trim', explode(',', (string) config('services.safety.notice_to')))));
        if (! $to) {
            $this->warn('Falta SAFETY_NOTICE_TO en el .env; no se envió nada.');

            return self::SUCCESS;
        }

        $today = today()->toDateString();
        $findings = SafetyFinding::with('inspection')->whereNull('closed_on')->where('due_on', '<', $today)->orderBy('due_on')->get();
        $actions = SafetyAction::with('incident')->whereNull('done_on')->where('due_on', '<', $today)->orderBy('due_on')->get();
        $total = $findings->count() + $actions->count();
        if ($total === 0) {
            $this->info('Sin pendientes vencidos; no se envió nada.');

            return self::SUCCESS;
        }

        Mail::to($to)->send(new SafetyOverdueMail($findings, $actions));
        $this->info("Aviso enviado: $total pendientes vencidos a ".count($to).' destinatarios.');

        return self::SUCCESS;
    }
}
