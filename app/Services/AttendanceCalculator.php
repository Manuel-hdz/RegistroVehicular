<?php

namespace App\Services;

use App\Models\AttendancePunch;
use App\Models\Personnel;
use App\Models\PersonnelCardexEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Asistencia por día a partir de las checadas y el turno de cada colaborador.
 * Con turno: entrada = primera checada en la ventana del turno, salida = última (si pasó al menos una hora).
 * Retardo si la entrada pasa del inicio más la tolerancia; falta si no checó en un día laboral y el cardex no lo justifica.
 * Sin turno: se muestran la primera y la última checada del día, sin calificar retardo ni falta.
 */
class AttendanceCalculator
{
    public const STATUSES = [
        'asistencia' => 'Asistencia',
        'retardo' => 'Retardo',
        'incompleta' => 'Sin salida',
        'falta' => 'Falta',
        'justificada' => 'Justificada',
        'descanso' => 'Descanso',
        'sin_turno' => 'Checó (sin turno)',
        'sin_checada' => 'Sin checada',
    ];

    /** Orden para listar: primero lo que requiere atención. */
    public const PRIORITY = ['falta', 'retardo', 'incompleta', 'justificada', 'asistencia', 'sin_turno', 'descanso', 'sin_checada'];

    private const DAYS = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'];

    private const MONTHS = [1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio', 7 => 'julio',
        8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'];

    public static function longDate(Carbon $date): string
    {
        return ucfirst(self::DAYS[$date->isoWeekday()]).' '.$date->day.' de '.self::MONTHS[$date->month].' de '.$date->year;
    }

    public static function shortDate(Carbon $date): string
    {
        return ucfirst(mb_substr(self::DAYS[$date->isoWeekday()], 0, 3)).' '.$date->format('d/m/Y');
    }

    /** Códigos del cardex que justifican no checar. */
    public const JUSTIFIED_CODES = ['V', 'I', 'PSG', 'PCG', 'G', 'D'];

    /**
     * @param  Collection<int, Personnel>  $people  con workShift cargado
     * @return Collection<int, array<string, mixed>> una fila por persona y día
     */
    public function rows(Collection $people, Carbon $from, Carbon $to): Collection
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->startOfDay();
        $before = (int) config('attendance.window_before_minutes', 180);
        $after = (int) config('attendance.window_after_minutes', 300);

        $punches = AttendancePunch::query()
            ->whereIn('personnel_id', $people->pluck('id'))
            ->whereBetween('punched_at', [$from->copy()->subDay(), $to->copy()->addDays(2)])
            ->orderBy('punched_at')
            ->get(['personnel_id', 'punched_at'])
            ->groupBy('personnel_id');
        $cardex = PersonnelCardexEntry::query()
            ->whereIn('personnel_id', $people->pluck('id'))
            ->where('entry_date', '>=', $from->toDateString())
            ->where('entry_date', '<', $to->copy()->addDay()->toDateString())
            ->get(['personnel_id', 'entry_date', 'code'])
            ->keyBy(fn ($entry) => $entry->personnel_id.'|'.$entry->entry_date->toDateString());

        $rows = collect();
        foreach ($people as $person) {
            $own = $punches->get($person->id, collect())->pluck('punched_at');
            $shift = $person->workShift;
            for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
                $code = $cardex->get($person->id.'|'.$day->toDateString())?->code;
                $row = ['personnel' => $person, 'date' => $day->copy(), 'shift' => $shift, 'entry' => null, 'exit' => null,
                    'hours' => null, 'late_minutes' => 0, 'cardex' => $code, 'punch_count' => 0];

                if ($shift) {
                    $start = $shift->startsAt($day);
                    $end = $shift->endsAt($day);
                    $inWindow = $own->filter(fn ($at) => $at->gte($start->copy()->subMinutes($before)) && $at->lte($end->copy()->addMinutes($after)))->values();
                } else {
                    $inWindow = $own->filter(fn ($at) => $at->isSameDay($day))->values();
                }

                $row['punch_count'] = $inWindow->count();
                if ($inWindow->isNotEmpty()) {
                    $row['entry'] = $inWindow->first();
                    $last = $inWindow->last();
                    if ($row['entry']->diffInMinutes($last) >= 60) {
                        $row['exit'] = $last;
                        $row['hours'] = round($row['entry']->diffInMinutes($last) / 60, 2);
                    }
                }

                $row['status'] = match (true) {
                    ! $shift => $row['entry'] ? 'sin_turno' : 'sin_checada',
                    $row['entry'] === null && $code && in_array($code, self::JUSTIFIED_CODES, true) => 'justificada',
                    $row['entry'] === null && $shift->isRestDay($day) => 'descanso',
                    $row['entry'] === null => $day->isFuture() ? 'sin_checada' : 'falta',
                    default => null,
                };
                if ($row['status'] === null) {
                    $limit = $shift->startsAt($day)->addMinutes($shift->tolerance_minutes);
                    $row['late_minutes'] = $row['entry']->gt($limit) ? (int) $shift->startsAt($day)->diffInMinutes($row['entry']) : 0;
                    $row['status'] = $row['late_minutes'] > 0 ? 'retardo' : ($row['exit'] ? 'asistencia' : 'incompleta');
                }
                $rows->push($row);
            }
        }

        return $rows;
    }

    /**
     * Resumen por persona de un periodo.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    public function summary(Collection $rows): Collection
    {
        return $rows->groupBy(fn ($row) => $row['personnel']->id)->map(function (Collection $days) {
            $count = fn (string ...$statuses) => $days->whereIn('status', $statuses)->count();

            return [
                'personnel' => $days->first()['personnel'],
                'shift' => $days->first()['shift'],
                'worked' => $count('asistencia', 'retardo', 'incompleta', 'sin_turno'),
                'late' => $count('retardo'),
                'late_minutes' => $days->sum('late_minutes'),
                'incomplete' => $count('incompleta'),
                'absences' => $count('falta'),
                'justified' => $count('justificada'),
                'hours' => round($days->sum('hours'), 2),
            ];
        })->values();
    }
}
