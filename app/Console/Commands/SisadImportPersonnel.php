<?php

namespace App\Console\Commands;

use App\Models\Personnel;
use App\Models\PersonnelBeneficiary;
use App\Models\PersonnelAppointment;
use App\Models\PersonnelMovement;
use App\Models\Training;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Carga el JSON de sisad:exportar-personal. Busca a cada empleado por número de empleado y luego por RFC;
 * actualiza sus datos con los de SISAD (sin borrar lo que SISAD trae vacío), su estado de alta o baja, beneficiarios,
 * historial, capacitaciones y nombramientos. Se puede correr las veces que haga falta hasta el corte. Sin --aplicar solo es una simulación.
 */
class SisadImportPersonnel extends Command
{
    protected $signature = 'sisad:importar-personal
        {archivo : JSON generado por sisad:exportar-personal}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Importa el expediente de personal de SISAD';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data) || ($data['type'] ?? null) !== 'personal') {
            $this->error('El archivo no existe o no es una exportación de personal de SISAD.');

            return self::FAILURE;
        }

        $apply = (bool) $this->option('aplicar');
        $stats = ['nuevos' => 0, 'actualizados' => 0, 'sin_cambios' => 0, 'altas' => 0, 'bajas' => 0, 'fotos' => 0,
            'beneficiarios' => 0, 'movimientos' => 0, 'capacitaciones' => 0, 'asistencias' => 0, 'nombramientos' => 0];
        $conflicts = [];
        $photos = [];

        $run = function () use ($data, &$stats, &$conflicts, &$photos) {
            $beneficiaries = collect($data['beneficiaries'] ?? [])->groupBy(fn ($row) => strtoupper($row['rfc']));
            $movements = collect($data['movements'] ?? [])->groupBy(fn ($row) => strtoupper($row['rfc']));
            $attendance = collect($data['training_attendees'] ?? [])->groupBy(fn ($row) => strtoupper($row['rfc']));
            $appointments = collect($data['appointments'] ?? [])->groupBy(fn ($row) => strtoupper($row['rfc']));

            // Catálogo de cursos: se actualiza por su clave de SISAD.
            $trainingIds = [];
            foreach ($data['trainings'] ?? [] as $course) {
                $training = Training::updateOrCreate(['legacy_code' => $course['clave']], [
                    'name' => Str::limit($course['nombre'], 150, ''),
                    'standard' => $course['norma'] ? Str::limit($course['norma'], 60, '') : null,
                    'topic' => $course['tema'] ? Str::limit($course['tema'], 250, '') : null,
                    'description' => $course['descripcion'] ? Str::limit($course['descripcion'], 500, '') : null,
                    'hours' => $course['horas'] !== null && $course['horas'] > 0 && $course['horas'] < 10000 ? $course['horas'] : null,
                    'modality' => array_key_exists((int) $course['modalidad'], Training::MODALITIES) ? $course['modalidad'] : null,
                    'objective' => array_key_exists((int) $course['objetivo'], Training::OBJECTIVES) ? $course['objetivo'] : null,
                    'starts_on' => $course['inicio'],
                    'ends_on' => $course['fin'] ?: $course['inicio'],
                    'instructor_type' => $course['tipo_instructor'] ? Str::limit(Str::lower($course['tipo_instructor']), 10, '') : null,
                    'instructor' => $course['instructor'] ? Str::limit($course['instructor'], 160, '') : null,
                    'instructor_registry' => $course['registro_stps'] ? Str::limit($course['registro_stps'], 30, '') : null,
                ]);
                $trainingIds[$course['clave']] = $training->id;
                $stats['capacitaciones'] += $training->wasRecentlyCreated ? 1 : 0;
            }

            // Números de SISAD: un registro con otro número de SISAD es otra persona (o un reingreso), no se mezcla.
            $numbers = collect($data['employees'])->pluck('numero')->filter()->all();
            foreach (collect($data['employees'])->pluck('numero')->filter()->duplicates()->unique() as $number) {
                $conflicts[] = 'El número '.$number.' está repetido en SISAD: se queda el último registro.';
            }

            foreach ($data['employees'] as $row) {
                if (! $row['numero'] || ! $row['nombre'] || ! $row['paterno']) {
                    $conflicts[] = 'Sin número o nombre: RFC '.($row['rfc'] ?? '?');

                    continue;
                }
                $rfc = strtoupper((string) $row['rfc']);
                $personnel = Personnel::where('employee_number', $row['numero'])->first()
                    ?? ($rfc !== '' ? Personnel::where('rfc', $rfc)->whereNotIn('employee_number', $numbers)->first() : null);
                $isNew = ! $personnel;
                $personnel ??= new Personnel(['employee_number' => $row['numero'], 'pending_vacation_days' => 0]);
                if (! $isNew && $personnel->employee_number !== $row['numero']) {
                    $conflicts[] = $personnel->employee_number.' '.$personnel->full_name.': en SISAD tiene el número '.$row['numero'].' (se deja el actual).';
                }

                $wasActive = $isNew ? null : (bool) $personnel->active;
                $personMovements = $movements->get($rfc, collect());
                $lastLeave = $personMovements->where('tipo', 'baja')->max('fecha');
                [$sex, $birthDate] = $this->fromCurp((string) $row['curp']);

                $values = array_filter([
                    'first_name' => $row['nombre'],
                    'last_name' => $row['paterno'],
                    'middle_name' => $row['materno'],
                    'curp' => $row['curp'] ? strtoupper(substr($row['curp'], 0, 18)) : null,
                    'rfc' => $rfc !== '' ? substr($rfc, 0, 13) : null,
                    'nss' => $row['nss'] ? substr($row['nss'], 0, 20) : null,
                    'marital_status' => $row['estado_civil'] ? Str::title(Str::lower($row['estado_civil'])) : null,
                    'sex' => $personnel->sex ?: $sex,
                    'birth_date' => $personnel->birth_date ?: $birthDate,
                    'department' => $row['area'],
                    'position' => $row['puesto'],
                    'hire_date' => $row['fecha_ingreso'],
                    'account_number' => $row['cuenta_bancaria'] ? substr($row['cuenta_bancaria'], 0, 50) : null,
                    'phone' => $row['telefono'] ? substr($row['telefono'], 0, 40) : null,
                    'address' => $row['domicilio'] ? Str::limit($row['domicilio'], 252, '') : null,
                    'emergency_contact_name' => $row['contacto_emergencia'] ? Str::limit($row['contacto_emergencia'], 150, '') : null,
                    'emergency_contact_phone' => $row['telefono_emergencia'] ? substr($row['telefono_emergencia'], 0, 40) : null,
                    'blood_type' => $row['tipo_sangre'] ? substr(strtoupper(str_replace(' ', '', $row['tipo_sangre'])), 0, 5) : null,
                    'daily_salary' => $row['sueldo_diario'] > 0 ? $row['sueldo_diario'] : null,
                    'workday_hours' => $row['jornada'] ?: null,
                    'cost_control_code' => $row['centro_costos'],
                    'cost_control_name' => $row['centro_costos_nombre'],
                    'education_level' => $row['escolaridad'],
                    'education_document' => $row['documento_estudios'],
                    'school_type' => $row['tipo_escuela'],
                    'career' => $row['carrera'] ? Str::limit($row['carrera'], 120, '') : null,
                    'birthplace' => $row['lugar_nacimiento'] ? Str::limit($row['lugar_nacimiento'], 120, '') : null,
                    'nationality' => $row['nacionalidad'] ? Str::limit($row['nacionalidad'], 60, '') : null,
                    'dependents' => $row['dependientes'],
                    'disability' => $row['discapacidad'] && ! in_array(Str::upper($row['discapacidad']), ['NO', 'NINGUNA', 'N/A'], true) ? Str::limit($row['discapacidad'], 120, '') : null,
                    'notes' => $row['observaciones'],
                ], fn ($value) => $value !== null && $value !== '');
                $values['food_allowance'] = (bool) $row['derecho_alimentos'];
                $values['active'] = (bool) $row['activo'];
                $values['terminated_at'] = $row['activo'] ? null : ($lastLeave ?: $personnel->terminated_at ?: $row['fecha_ingreso']);

                $personnel->fill($values);
                $dirty = array_diff(array_keys($personnel->getDirty()), ['sisad_synced_at']);
                $personnel->sisad_synced_at = now();
                $personnel->save();

                if ($isNew) {
                    $stats['nuevos']++;
                } elseif ($dirty) {
                    $stats['actualizados']++;
                } else {
                    $stats['sin_cambios']++;
                }
                if ($wasActive !== null && $wasActive !== (bool) $row['activo']) {
                    $stats[$row['activo'] ? 'altas' : 'bajas']++;
                }

                if ($row['foto'] && ! $personnel->photo_path) {
                    $photos[$personnel->id] = $row['foto'];
                    $stats['fotos']++;
                }

                $personBeneficiaries = $beneficiaries->get($rfc, collect());
                if ($personBeneficiaries->isNotEmpty()) {
                    $personnel->beneficiaries()->delete();
                    foreach ($personBeneficiaries as $beneficiary) {
                        $personnel->beneficiaries()->create([
                            'name' => Str::limit($beneficiary['nombre'], 150, ''),
                            'relationship' => $beneficiary['parentesco'] ? Str::limit($beneficiary['parentesco'], 60, '') : null,
                            'age' => $beneficiary['edad'] !== null && $beneficiary['edad'] >= 0 && $beneficiary['edad'] < 120 ? $beneficiary['edad'] : null,
                            'percentage' => $beneficiary['porcentaje'] !== null && $beneficiary['porcentaje'] <= 100 ? $beneficiary['porcentaje'] : null,
                        ]);
                        $stats['beneficiarios']++;
                    }
                }

                $courses = $attendance->get($rfc, collect())->map(fn ($row) => $trainingIds[$row['clave']] ?? null)->filter()->unique()->values();
                if ($courses->isNotEmpty()) {
                    $stats['asistencias'] += count($personnel->trainings()->syncWithoutDetaching($courses->all())['attached']);
                }
                foreach ($appointments->get($rfc, collect()) as $appointment) {
                    $created = PersonnelAppointment::firstOrCreate(['legacy_id' => $appointment['id']], [
                        'personnel_id' => $personnel->id,
                        'appointed_on' => $appointment['fecha'],
                        'area' => $appointment['area'] ? Str::limit($appointment['area'], 120, '') : null,
                        'position' => Str::limit($appointment['puesto'], 120, ''),
                        'objective' => $appointment['objetivo'],
                    ]);
                    $stats['nombramientos'] += $created->wasRecentlyCreated ? 1 : 0;
                }

                // Historial: cada alta (ingreso) y cada baja o cambio de puesto que registró SISAD.
                $history = $personMovements
                    ->flatMap(fn ($movement) => array_filter([
                        $movement['fecha_ingreso'] ? ['tipo' => 'alta', 'fecha' => $movement['fecha_ingreso'], 'area' => $movement['area'], 'puesto' => $movement['puesto'], 'observaciones' => null] : null,
                        $movement,
                    ]))
                    ->push(['tipo' => 'alta', 'fecha' => $row['fecha_ingreso'], 'area' => $row['area'], 'puesto' => $row['puesto'], 'observaciones' => null])
                    ->filter(fn ($movement) => $movement['fecha'])
                    ->unique(fn ($movement) => $movement['tipo'].'|'.$movement['fecha']);
                foreach ($history as $movement) {
                    $key = sha1('sisad|'.$rfc.'|'.$row['numero'].'|'.$movement['tipo'].'|'.$movement['fecha']);
                    $created = PersonnelMovement::firstOrCreate(['legacy_key' => $key], [
                        'personnel_id' => $personnel->id,
                        'type' => $movement['tipo'],
                        'moved_on' => $movement['fecha'],
                        'department' => $movement['area'] ? Str::limit($movement['area'], 120, '') : null,
                        'position' => $movement['puesto'] ? Str::limit($movement['puesto'], 120, '') : null,
                        'notes' => $movement['observaciones'] ? Str::limit($movement['observaciones'], 500, '') : null,
                        'source' => 'sisad',
                    ]);
                    $stats['movimientos'] += $created->wasRecentlyCreated ? 1 : 0;
                }
            }

        };

        DB::beginTransaction();
        try {
            $run();
            $apply ? DB::commit() : DB::rollBack();
        } catch (\Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }

        if ($apply) {
            foreach ($photos as $personnelId => $photo) {
                $file = 'personnel/photos/sisad-'.$personnelId.'-'.Str::random(8).'.jpg';
                Storage::disk('local')->put($file, base64_decode($photo));
                Personnel::whereKey($personnelId)->update(['photo_path' => $file]);
            }
            app(SystemAudit::class)->record('imported', 'Importación del personal de SISAD: '.$stats['nuevos'].' nuevos, '
                .$stats['actualizados'].' actualizados.', ['subject_type' => 'personnels']);
        }

        $this->table(['Concepto', 'Cantidad'], collect([
            'Empleados nuevos' => $stats['nuevos'],
            'Empleados actualizados' => $stats['actualizados'],
            'Sin cambios' => $stats['sin_cambios'],
            'Pasan a activos' => $stats['altas'],
            'Pasan a baja' => $stats['bajas'],
            'Fotos nuevas' => $stats['fotos'],
            'Beneficiarios' => $stats['beneficiarios'],
            'Movimientos de historial nuevos' => $stats['movimientos'],
            'Capacitaciones nuevas' => $stats['capacitaciones'],
            'Asistencias a capacitación nuevas' => $stats['asistencias'],
            'Nombramientos nuevos' => $stats['nombramientos'],
        ])->map(fn ($value, $label) => [$label, $value])->values()->all());

        foreach (array_slice($conflicts, 0, 30) as $conflict) {
            $this->warn($conflict);
        }
        if (count($conflicts) > 30) {
            $this->warn('… y '.(count($conflicts) - 30).' avisos más.');
        }

        $this->comment($apply
            ? 'Listo. Borra el archivo JSON del servidor: trae datos personales y sueldos.'
            : 'Simulación: no se guardó nada. Repite con --aplicar para cargar el personal.');

        return self::SUCCESS;
    }

    /** @return array{0: ?string, 1: ?string} Sexo y fecha de nacimiento a partir de la CURP. */
    private function fromCurp(string $curp): array
    {
        $curp = strtoupper(trim($curp));
        if (! preg_match('/^[A-Z]{4}(\d{2})(\d{2})(\d{2})([HM])/', $curp, $match)) {
            return [null, null];
        }
        $year = (int) $match[1];
        $year += $year > (int) now()->format('y') ? 1900 : 2000;
        $date = checkdate((int) $match[2], (int) $match[3], $year) ? sprintf('%04d-%02d-%02d', $year, $match[2], $match[3]) : null;

        return [$match[4] === 'H' ? 'Masculino' : 'Femenino', $date];
    }
}
