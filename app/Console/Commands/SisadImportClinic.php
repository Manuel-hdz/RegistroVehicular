<?php

namespace App\Console\Commands;

use App\Models\ClinicCompany;
use App\Models\ClinicDoctor;
use App\Models\MedicalExam;
use App\Models\Personnel;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga el JSON de sisad:exportar-clinica. Busca por folio: crea los nuevos y actualiza los que siguen siendo de SISAD;
 * un historial ya editado aquí no se toca. Liga al empleado por número o por nombre exacto. Sin --aplicar solo simula.
 */
class SisadImportClinic extends Command
{
    protected $signature = 'sisad:importar-clinica
        {archivo : JSON generado por sisad:exportar-clinica}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Importa los historiales clínicos de SISAD';

    private const TYPES = ['INGRESO' => 'ingreso', 'PERIODICO' => 'periodico', 'EMPRESA EXTERNA' => 'externo'];

    public function handle(): int
    {
        $path = $this->argument('archivo');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data) || ($data['type'] ?? null) !== 'clinica') {
            $this->error('El archivo no existe o no es una exportación de clínica de SISAD.');

            return self::FAILURE;
        }

        $stats = ['nuevos' => 0, 'actualizados' => 0, 'editados_aqui' => 0, 'sin_fecha' => 0, 'ligados' => 0, 'empresas' => 0];

        $run = function () use ($data, &$stats) {
            $people = Personnel::get(['id', 'employee_number', 'first_name', 'last_name', 'middle_name']);
            $byNumber = $people->filter(fn ($p) => filled($p->employee_number))->keyBy(fn ($p) => ltrim((string) $p->employee_number, '0'));
            $byName = $people->groupBy(fn ($p) => self::name($p->full_name))->filter(fn ($group) => $group->count() === 1)->map->first();
            $existing = MedicalExam::all()->keyBy('folio');

            foreach ($data['exams'] as $row) {
                if (! $row['fecha'] || ! $row['nombre']) {
                    $stats['sin_fecha']++;

                    continue;
                }
                $exam = $existing->get($row['folio']);
                if ($exam && $exam->legacy_source !== 'sisad') {
                    $stats['editados_aqui']++;

                    continue;
                }
                $number = $row['numero'] && ctype_digit($row['numero']) ? ltrim($row['numero'], '0') : null;
                $person = ($number ? $byNumber->get($number) : null) ?? $byName->get(self::name($row['nombre']));
                $stats['ligados'] += $person ? 1 : 0;
                $exam ??= new MedicalExam(['folio' => Str::limit($row['folio'], 20, '')]);
                $isNew = ! $exam->exists;
                $exam->fill([
                    'exam_type' => self::TYPES[Str::upper(Str::ascii((string) $row['clasificacion']))] ?? 'ingreso',
                    'personnel_id' => $person?->id,
                    'employee_number' => $row['numero'] ? Str::limit($row['numero'], 20, '') : null,
                    'full_name' => Str::limit($row['nombre'], 120, ''),
                    'company' => $row['empresa'] ? Str::limit($row['empresa'], 120, '') : null,
                    'position' => $row['puesto'] ? Str::limit($row['puesto'], 120, '') : null,
                    'examined_on' => $row['fecha'],
                    'doctor' => ClinicDoctor::forExam($row['fecha'], $row['medico'] ? Str::limit($row['medico'], 120, '') : null),
                    'next_exam_on' => $row['proximo'],
                    'legacy_source' => 'sisad',
                ]);
                // El cifrado cambia en cada guardado: se compara el contenido, no el texto cifrado.
                $changed = $exam->isDirty() || $exam->data != $row['data'];
                if ($changed) {
                    $exam->data = $row['data'];
                    $exam->save();
                    $stats[$isNew ? 'nuevos' : 'actualizados']++;
                }
            }

            foreach ($data['companies'] ?? [] as $row) {
                $clean = fn ($v) => preg_match('/^[\s.,\-]*$/', (string) $v) ? null : trim(preg_replace('/\s+/', ' ', (string) $v));
                $name = Str::limit(Str::upper((string) $clean($row['nom_empresa'])), 120, '');
                // Un nombre repetido o ya registrado aquí con otra empresa se omite: el nombre es único.
                if ($name === '' || ClinicCompany::where('name', $name)->where(fn ($q) => $q->whereNull('legacy_id')->orWhere('legacy_id', '!=', $row['id_empresa']))->exists()) {
                    continue;
                }
                $address = implode(', ', array_filter([implode(' ', array_filter([$clean($row['calle']), $clean($row['numero_ext']), $clean($row['numero_int'])])), $clean($row['colonia']), $clean($row['ciudad']), $clean($row['estado'])]));
                ClinicCompany::updateOrCreate(['legacy_id' => (int) $row['id_empresa']], ['name' => $name, 'legal_name' => Str::limit((string) $clean($row['razon_social']), 160, '') ?: null,
                    'business_type' => Str::limit((string) $clean($row['tipo_empresa']), 60, '') ?: null, 'address' => Str::limit($address, 255, '') ?: null,
                    'phone' => Str::limit((string) $clean($row['telefono']), 40, '') ?: null]);
                $stats['empresas']++;
            }
        };

        DB::beginTransaction();
        try {
            $run();
            $this->option('aplicar') ? DB::commit() : DB::rollBack();
        } catch (\Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }

        if ($this->option('aplicar')) {
            app(SystemAudit::class)->record('imported', 'Importación de historiales clínicos de SISAD: '.$stats['nuevos'].' nuevos, '
                .$stats['actualizados'].' actualizados.', ['subject_type' => 'medical_exams']);
        }

        $this->table(['Concepto', 'Cantidad'], [
            ['Historiales nuevos', $stats['nuevos']],
            ['Historiales actualizados', $stats['actualizados']],
            ['Editados aquí (no se tocan)', $stats['editados_aqui']],
            ['Sin fecha o sin nombre (no se importan)', $stats['sin_fecha']],
            ['Ligados a un empleado', $stats['ligados']],
        ]);
        $this->info('Empresas externas: '.$stats['empresas'].'.');
        $this->comment($this->option('aplicar') ? 'Listo. Borra el archivo JSON: trae datos médicos.' : 'Simulación: no se guardó nada. Repite con --aplicar para cargar.');

        return self::SUCCESS;
    }

    private static function name(string $name): string
    {
        return Str::upper(preg_replace('/\s+/', ' ', trim(Str::ascii($name))));
    }
}
