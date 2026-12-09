<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Guarda checadas del reloj sin duplicar (empleado + fecha y hora) y las liga al colaborador por número. */
class AttendancePunchIngest
{
    /**
     * @param  iterable<array{empleado: mixed, fecha: string, hora: string}>  $rows
     * @return array{received: int, stored: int}
     */
    public function store(iterable $rows): array
    {
        $personnel = DB::table('personnels')->pluck('id', 'employee_number')->mapWithKeys(fn ($id, $number) => [trim((string) $number) => $id]);
        $now = now();
        $received = 0;
        $records = [];
        foreach ($rows as $row) {
            $received++;
            $number = trim((string) ($row['empleado'] ?? ''));
            $date = (string) ($row['fecha'] ?? '');
            $time = (string) ($row['hora'] ?? '');
            if ($number === '' || ! preg_match('/^(19|20)\d{2}-\d{2}-\d{2}$/', $date) || ! preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
                continue;
            }
            $records[] = [
                'employee_number' => $number,
                'personnel_id' => $personnel[$number] ?? null,
                'punched_at' => $date.' '.(strlen($time) === 5 ? $time.':00' : $time),
                'source' => 'reloj',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $stored = 0;
        foreach (array_chunk($records, 500) as $chunk) {
            $stored += DB::table('attendance_punches')->insertOrIgnore($chunk);
        }

        return ['received' => $received, 'stored' => $stored];
    }

    /** Liga a su colaborador las checadas que llegaron antes de que existiera su número. */
    public function linkOrphans(): int
    {
        return DB::table('attendance_punches as a')->whereNull('a.personnel_id')
            ->whereExists(fn ($q) => $q->from('personnels as p')->whereColumn('p.employee_number', 'a.employee_number'))
            ->update(['personnel_id' => DB::raw('(SELECT p.id FROM personnels p WHERE p.employee_number = attendance_punches.employee_number)')]);
    }
}
