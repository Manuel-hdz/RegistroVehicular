<?php

namespace App\Support;

use App\Http\Controllers\PayrollPresheetController;
use App\Mail\FindingAlertMail;
use App\Models\AppSetting;
use App\Models\HrUnit;
use App\Models\PayrollPresheet;
use App\Models\PayrollPresheetDesignee;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Payroll\PayrollRunBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/** Fecha límite de la pre-nómina: una regla semanal, con cambios para semanas concretas, y los avisos a los designados. */
class PresheetDeadline
{
    /** Días desde el jueves en que empieza la semana => nombre. */
    public const DAYS = [4 => 'Lunes', 5 => 'Martes', 6 => 'Miércoles (último día de la semana)', 7 => 'Jueves siguiente', 8 => 'Viernes siguiente'];

    private const RULE = 'presheet_deadline';

    private const WEEKS = 'presheet_deadline_weeks';

    /** @return array{day: int, time: string, notice: int, since: string}|null */
    public static function rule(): ?array
    {
        return json_decode((string) AppSetting::get(self::RULE, ''), true) ?: null;
    }

    public static function saveRule(int $day, string $time, int $notice): void
    {
        // «since»: lo que venció antes de configurar la fecha no se reclama.
        AppSetting::set(self::RULE, json_encode(['day' => $day, 'time' => $time, 'notice' => $notice, 'since' => self::rule()['since'] ?? now()->toDateTimeString()]));
    }

    /** Cambia la fecha de una sola semana; sin fecha vuelve a la regla. */
    public static function saveWeek(Carbon $start, ?Carbon $deadline): void
    {
        $weeks = array_filter(self::weeks(), fn ($key) => $key >= today()->subWeeks(8)->toDateString(), ARRAY_FILTER_USE_KEY);
        unset($weeks[$start->toDateString()]);
        AppSetting::set(self::WEEKS, json_encode($weeks + ($deadline ? [$start->toDateString() => $deadline->format('Y-m-d H:i')] : [])));
    }

    public static function isCustom(Carbon $start): bool
    {
        return isset(self::weeks()[$start->toDateString()]);
    }

    /** Fecha límite de la semana que empieza en $start; null si RH no la ha configurado. */
    public static function for(Carbon $start): ?Carbon
    {
        if (! $rule = self::rule()) {
            return null;
        }
        $custom = self::weeks()[$start->toDateString()] ?? null;

        return $custom ? Carbon::parse($custom) : $start->copy()->addDays($rule['day'])->setTimeFromTimeString($rule['time']);
    }

    /** Lo que este usuario debe enviar y ya está por vencer o venció. */
    public static function pendingFor(?User $user): Collection
    {
        if (! $user?->canPerform('prenomina', 'capturar') || ! self::rule()) {
            return collect();
        }

        return self::pending(HrUnit::where('active', true)->whereIn('id', PayrollPresheetDesignee::where('user_id', $user->id)->select('hr_unit_id'))->orderBy('name')->get());
    }

    /** Correos a los designados: uno al abrirse el aviso y otro al vencer. Devuelve cuántos salieron. */
    public static function remind(): int
    {
        if (! self::rule()) {
            return 0;
        }
        $designees = PayrollPresheetDesignee::with('user')->whereNotNull('email')->get()
            ->filter(fn ($d) => $d->user->canPerform('prenomina', 'capturar'))->groupBy('hr_unit_id');
        $sent = 0;
        foreach (self::pending(HrUnit::where('active', true)->whereIn('id', $designees->keys())->get()) as $item) {
            $notice = $item['start']->toDateString().($item['late'] ? ':2' : ':1');
            // Las claves crecen con la semana y el tipo: nunca se repite un aviso ni se regresa a uno anterior.
            foreach ($designees[$item['unit']->id]->filter(fn ($d) => $d->last_notice === null || $d->last_notice < $notice) as $designee) {
                $sent += (int) rescue(function () use ($designee, $item, $notice) {
                    Mail::to($designee->email)->send(self::mail($item));
                    PayrollPresheetDesignee::whereKey($designee->id)->update(['last_notice' => $notice]);
                    $designee->last_notice = $notice;

                    return true;
                }, false);
            }
        }

        return $sent;
    }

    private static function mail(array $item): FindingAlertMail
    {
        return new FindingAlertMail(($item['late'] ? 'Venció el envío de la pre-nómina de ' : 'Falta enviar la pre-nómina de ').$item['unit']->name, [
            'Unidad' => $item['unit']->name,
            'Semana' => $item['start']->format('d/m/Y').' al '.$item['start']->copy()->addDays(6)->format('d/m/Y'),
            'Fecha límite' => $item['deadline']->format('d/m/Y H:i'),
        ], ['Capturar y enviar' => route('presheets.edit', [$item['unit'], $item['start']->toDateString()])]);
    }

    /** Semanas sin enviar de esas unidades, la más antigua primero. No cuenta unidades sin gente ni semanas con la nómina ya cerrada. */
    private static function pending(Collection $units): Collection
    {
        $rule = self::rule();
        $current = PayrollPresheetController::weekStart(today());
        $builder = app(PayrollRunBuilder::class);
        $items = collect();
        foreach ($units->isEmpty() ? [] : [$current->copy()->subWeek(), $current] as $start) {
            $deadline = self::for($start);
            if ($deadline->lt($rule['since']) || now()->lt($deadline->copy()->subDays($rule['notice']))) {
                continue;
            }
            $sent = PayrollPresheet::whereDate('starts_on', $start->toDateString())->where('status', 'enviada')->pluck('hr_unit_id');
            $closed = PayrollRun::where('type', 'ordinaria')->where('frequency', 'semanal')->where('status', '!=', 'borrador')
                ->whereDate('starts_on', $start->toDateString())->get(['unit']);
            foreach ($units->whereNotIn('id', $sent) as $unit) {
                if ($closed->contains(fn ($run) => ! $run->unit || $run->unit === $unit->name) || ! $builder->unitPeople($unit, $start)->exists()) {
                    continue;
                }
                $items->push(['unit' => $unit, 'start' => $start, 'deadline' => $deadline, 'late' => now()->gt($deadline)]);
            }
        }

        return $items;
    }

    private static function weeks(): array
    {
        return json_decode((string) AppSetting::get(self::WEEKS, ''), true) ?: [];
    }
}
