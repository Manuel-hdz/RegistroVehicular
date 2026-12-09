<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corre en una PC de la red interna. Solo lee bd_recursos de SISAD: empleados con sus datos, fotos reducidas,
 * beneficiarios, historial de bajas y cambios de puesto, capacitaciones y nombramientos. Deja un JSON para sisad:importar-personal.
 * El archivo trae datos personales y sueldos: hay que borrarlo del servidor al terminar la importación.
 */
class SisadExportPersonnel extends Command
{
    protected $signature = 'sisad:exportar-personal
        {--fotos=activos : De quién se exportan las fotos: activos, todos o ninguno}
        {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta el personal de SISAD (expediente, fotos, beneficiarios e historial) a un archivo JSON';

    private const EDUCATION = [1 => 'Primaria', 2 => 'Secundaria', 3 => 'Bachillerato', 4 => 'Carrera técnica', 5 => 'Licenciatura',
        6 => 'Especialidad', 7 => 'Maestría', 8 => 'Doctorado'];

    private const DOCUMENTS = [1 => 'Título', 2 => 'Certificado', 3 => 'Diploma', 4 => 'Otro'];

    public function handle(): int
    {
        $photos = $this->option('fotos');
        if (! in_array($photos, ['activos', 'todos', 'ninguno'], true)) {
            $this->error('--fotos debe ser activos, todos o ninguno.');

            return self::FAILURE;
        }

        $db = DB::connection('sisad');
        $costControls = collect($db->select('SELECT id_control_costos, descripcion FROM bd_recursos.control_costos'))
            ->mapWithKeys(fn ($row) => [$row->id_control_costos => self::text($row->descripcion)]);

        $employees = [];
        $withPhoto = 0;
        $rows = $db->select('SELECT e.*, (SELECT GROUP_CONCAT(o.departamento) FROM bd_recursos.organigrama o WHERE o.empleados_rfc_empleado = e.rfc_empleado) AS organigrama
            FROM bd_recursos.empleados e ORDER BY e.id_empleados_empresa');
        foreach ($rows as $row) {
            $active = strtoupper(trim((string) $row->estado_actual)) === 'ALTA';
            $photo = null;
            if ($photos === 'todos' || ($photos === 'activos' && $active)) {
                $photo = self::photo($row->fotografia);
                $withPhoto += $photo ? 1 : 0;
            }

            $employees[] = [
                'rfc' => self::text($row->rfc_empleado),
                'numero' => self::text((string) $row->id_empleados_empresa),
                'curp' => self::text($row->curp),
                'nombre' => self::text($row->nombre),
                'paterno' => self::text($row->ape_pat),
                'materno' => self::text($row->ape_mat),
                'activo' => $active,
                'sueldo_diario' => $row->sueldo_diario === null ? null : round((float) $row->sueldo_diario, 2),
                'tipo_sangre' => self::text($row->tipo_sangre),
                'nss' => self::text($row->no_ss),
                'fecha_ingreso' => self::date($row->fecha_ingreso),
                'puesto' => self::text($row->puesto),
                'area' => self::text($row->area),
                'cuenta_bancaria' => self::text($row->no_cta),
                'jornada' => is_numeric($row->jornada) ? (int) $row->jornada : null,
                'domicilio' => collect([
                    trim(collect([$row->calle, $row->num_ext ? 'No. '.$row->num_ext : null, $row->num_int ? 'Int. '.$row->num_int : null])->map(fn ($v) => self::text($v))->filter()->implode(' ')),
                    self::text($row->colonia) ? 'Col. '.self::text($row->colonia) : null,
                    $row->cp ? 'C.P. '.$row->cp : null,
                    self::text($row->localidad), self::text($row->estado),
                ])->filter()->implode(', ') ?: null,
                'nacionalidad' => self::text($row->nacionalidad),
                'telefono' => self::text($row->telefono),
                'estado_civil' => self::text($row->edo_civil),
                'observaciones' => self::text($row->observaciones),
                'contacto_emergencia' => self::text($row->nom_accidente),
                'telefono_emergencia' => self::text($row->cel_accidente) ?: self::text($row->tel_accidente),
                'discapacidad' => self::text($row->discapacidad),
                'dependientes' => $row->hijos_dep_eco === null ? null : (int) $row->hijos_dep_eco,
                'escolaridad' => self::EDUCATION[(int) $row->nivel_estudio] ?? null,
                'documento_estudios' => self::DOCUMENTS[(int) $row->titulo] ?? null,
                'tipo_escuela' => ['1' => 'Pública', '2' => 'Privada'][(string) $row->tipo_escuela] ?? null,
                'carrera' => self::text($row->carrera),
                'lugar_nacimiento' => self::text($row->lugar_nacimiento),
                'centro_costos' => self::text($row->id_control_costos),
                'centro_costos_nombre' => $costControls[$row->id_control_costos] ?? null,
                'derecho_alimentos' => (int) $row->derecho_alimentos === 1,
                'foto' => $photo,
            ];
        }

        $beneficiaries = collect($db->select('SELECT empleados_rfc_empleado AS rfc, nombre, parentesco, edad, porcentaje FROM bd_recursos.beneficiarios'))
            ->map(fn ($row) => [
                'rfc' => self::text($row->rfc), 'nombre' => self::text($row->nombre), 'parentesco' => self::text($row->parentesco),
                'edad' => is_numeric($row->edad) ? (int) $row->edad : null,
                'porcentaje' => is_numeric(str_replace('%', '', (string) $row->porcentaje)) ? (float) str_replace('%', '', (string) $row->porcentaje) : null,
            ])->filter(fn ($row) => $row['rfc'] && $row['nombre'])->values()->all();

        $movements = collect($db->select('SELECT empleados_rfc_empleado AS rfc, fecha_ingreso, fecha_baja, fecha_mod_puesto, area, puesto, observaciones FROM bd_recursos.bajas_modificaciones'))
            ->map(fn ($row) => [
                'rfc' => self::text($row->rfc),
                'tipo' => self::date($row->fecha_baja) ? 'baja' : 'cambio_puesto',
                'fecha' => self::date($row->fecha_baja) ?: self::date($row->fecha_mod_puesto),
                'fecha_ingreso' => self::date($row->fecha_ingreso),
                'area' => self::text($row->area),
                'puesto' => self::text($row->puesto),
                'observaciones' => self::text($row->observaciones),
            ])->filter(fn ($row) => $row['rfc'] && $row['fecha'])->values()->all();

        $trainings = collect($db->select('SELECT * FROM bd_recursos.capacitaciones'))
            ->map(fn ($row) => [
                'clave' => self::text($row->id_capacitacion), 'nombre' => self::text($row->nom_capacitacion), 'norma' => self::text($row->norma),
                'tema' => self::text($row->tema), 'descripcion' => self::text($row->descripcion),
                'horas' => is_numeric($row->hrs_capacitacion) ? (float) $row->hrs_capacitacion : null,
                'modalidad' => (int) $row->modalidad ?: null, 'objetivo' => (int) $row->objetivo ?: null,
                'inicio' => self::date($row->fecha_inicio), 'fin' => self::date($row->fecha_fin),
                'tipo_instructor' => self::text($row->tipo_instructor), 'instructor' => self::text($row->instructor),
                'registro_stps' => self::text($row->reg_instructor_stps),
            ])->filter(fn ($row) => $row['clave'] && $row['nombre'])->values()->all();
        $trainingAttendees = collect($db->select('SELECT empleados_rfc_empleado AS rfc, capacitaciones_id_capacitacion AS clave FROM bd_recursos.empleados_reciben_capacitaciones'))
            ->map(fn ($row) => ['rfc' => self::text($row->rfc), 'clave' => self::text($row->clave)])
            ->filter(fn ($row) => $row['rfc'] && $row['clave'])->values()->all();
        $appointments = collect($db->select('SELECT * FROM bd_recursos.nombramientos'))
            ->map(fn ($row) => ['id' => (int) $row->id, 'rfc' => self::text($row->empleados_rfc_empleado), 'fecha' => self::date($row->fecha),
                'area' => self::text($row->area), 'puesto' => self::text($row->puesto), 'objetivo' => self::text($row->objetivo)])
            ->filter(fn ($row) => $row['rfc'] && $row['fecha'] && $row['puesto'])->values()->all();

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'personal-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        file_put_contents($path, json_encode([
            'source' => 'sisad',
            'type' => 'personal',
            'generated_at' => now()->toIso8601String(),
            'employees' => $employees,
            'beneficiaries' => $beneficiaries,
            'movements' => $movements,
            'trainings' => $trainings,
            'training_attendees' => $trainingAttendees,
            'appointments' => $appointments,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

        $this->info(count($employees).' empleados ('.$withPhoto.' con foto), '.count($beneficiaries).' beneficiarios y '
            .count($movements).' movimientos, '.count($trainings).' capacitaciones ('.count($trainingAttendees).' asistencias) y '
            .count($appointments).' nombramientos exportados a: '.$path);
        $this->warn('El archivo trae datos personales y sueldos: bórralo del servidor al terminar la importación.');

        return self::SUCCESS;
    }

    /** Reduce la foto a 600 px de lado y la regresa en JPEG base64. */
    private static function photo(?string $blob): ?string
    {
        if ($blob === null || strlen($blob) < 200) {
            return null;
        }
        $image = @imagecreatefromstring($blob);
        if (! $image) {
            return null;
        }
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 600 / max($width, $height));
        if ($scale < 1) {
            $resized = imagescale($image, (int) round($width * $scale), (int) round($height * $scale));
            imagedestroy($image);
            $image = $resized;
        }
        ob_start();
        imagejpeg($image, null, 82);
        imagedestroy($image);

        return base64_encode((string) ob_get_clean());
    }

    private static function date(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || str_starts_with($value, '0000') || $value < '1900-01-01' ? null : substr($value, 0, 10);
    }

    private static function text(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
