<?php

namespace App\Support;

/**
 * Campos del historial clínico, por sección. Las claves son las columnas de SISAD (bd_clinica), así la importación
 * copia tal cual y el formulario, la consulta y la impresión salen de esta misma lista.
 * Tipos: text (corto), long (texto largo), number, date.
 */
class MedicalExamForm
{
    public const SECTIONS = [
        'ficha' => ['label' => 'Ficha de identificación', 'source' => 'historial_clinico', 'fields' => [
            'sexo' => ['Sexo', 'text'], 'fecha_nac' => ['Fecha de nacimiento', 'date'], 'edad' => ['Edad', 'number'],
            'edo_civil' => ['Estado civil', 'text'], 'escolaridad' => ['Escolaridad', 'text'], 'num_afiliacion' => ['Número de afiliación (IMSS)', 'text'],
            'originario_de' => ['Originario de', 'text'], 'reside_en' => ['Reside en', 'text'], 'domicilio' => ['Domicilio', 'text'], 'telefono' => ['Teléfono', 'text'],
        ]],
        'antecedentes' => ['label' => 'Antecedentes', 'source' => 'antecedentes_fam', 'fields' => [
            'historia_familiar' => ['Heredofamiliares', 'long'], 'antecedentes' => ['Antecedentes', 'long'], 'historia_medica_ant' => ['Historia médica anterior', 'long'],
            'antecedentes_pp' => ['Personales patológicos', 'long'], 'enf_prof_secuelas' => ['Enfermedades profesionales y secuelas', 'long'],
        ]],
        'no_patologicos' => ['label' => 'Personales no patológicos', 'source' => 'ant_no_patologicos', 'fields' => [
            'actividad' => ['Actividad física', 'text'], 'etilismo' => ['Etilismo', 'text'], 'tabaquismo' => ['Tabaquismo', 'text'], 'otras_adicc' => ['Otras adicciones', 'text'],
        ]],
        'signos' => ['label' => 'Somatometría y signos vitales', 'source' => 'antecedentes_fam', 'fields' => [
            'peso_kg' => ['Peso (kg)', 'number'], 'talla_mts' => ['Talla (m)', 'number'], 'imc' => ['IMC', 'number'], 'pres_arterial' => ['Presión arterial', 'text'],
            'pulso' => ['Pulso', 'number'], 'respiracion' => ['Respiración', 'number'], 'temp' => ['Temperatura (°C)', 'number'], 'spo2' => ['SpO2 (%)', 'number'],
            'torax_diam_ap' => ['Tórax diámetro AP', 'text'], 'torax_diam_lat' => ['Tórax diámetro lateral', 'text'],
            'torax_circ_insp' => ['Circunferencia en inspiración', 'text'], 'torax_circ_exp' => ['Circunferencia en espiración', 'text'],
        ]],
        'aspectos_1' => ['label' => 'Exploración: aspecto general, ojos y oídos', 'source' => 'aspectos_grales_1', 'fields' => [
            'tipo_gral' => ['Tipo general', 'text'], 'nutricion' => ['Nutrición', 'text'], 'piel' => ['Piel', 'text'], 'lentes' => ['Usa lentes', 'text'],
            'ojo_der_vision' => ['Ojo derecho: visión', 'text'], 'ojo_der_pterygiones' => ['Ojo derecho: pterigiones', 'text'],
            'ojo_der_reflejos' => ['Ojo derecho: reflejos', 'text'], 'ojo_der_otros' => ['Ojo derecho: otros', 'text'],
            'ojo_izq_vision' => ['Ojo izquierdo: visión', 'text'], 'ojo_izq_pterygiones' => ['Ojo izquierdo: pterigiones', 'text'],
            'ojo_izq_reflejos' => ['Ojo izquierdo: reflejos', 'text'], 'ojo_izq_otros' => ['Ojo izquierdo: otros', 'text'],
            'oido_der_audicion' => ['Oído derecho: audición', 'text'], 'oido_der_canal' => ['Oído derecho: canal', 'text'], 'membrana_der' => ['Membrana derecha', 'text'],
            'oido_izq_audicion' => ['Oído izquierdo: audición', 'text'], 'oido_izq_canal' => ['Oído izquierdo: canal', 'text'], 'membrana_izq' => ['Membrana izquierda', 'text'],
            'tipo' => ['Tipo de hipoacusia', 'text'], 'porciento_hbc' => ['% HBC', 'text'], 'porciento_ipp' => ['% IPP', 'text'],
        ]],
        'aspectos_2' => ['label' => 'Exploración por aparatos y sistemas', 'source' => 'aspectos_grales_2', 'fields' => [
            'nariz' => ['Nariz', 'text'], 'obstruccion' => ['Obstrucción', 'text'], 'boca_garganta' => ['Boca y garganta', 'text'], 'encias' => ['Encías', 'text'],
            'dientes' => ['Dientes', 'text'], 'cuello' => ['Cuello', 'text'], 'linfaticos' => ['Linfáticos', 'text'], 'torax' => ['Tórax', 'text'],
            'corazon' => ['Corazón', 'text'], 'pulmones' => ['Pulmones', 'text'], 'abdomen' => ['Abdomen', 'text'], 'higado' => ['Hígado', 'text'], 'bazo' => ['Bazo', 'text'],
            'pared_abdominal' => ['Pared abdominal', 'text'], 'anillo' => ['Anillos', 'text'], 'hernias' => ['Hernias', 'text'], 'gen_uri' => ['Genitourinario', 'text'],
            'hidrocele' => ['Hidrocele', 'text'], 'varicocele' => ['Varicocele', 'text'], 'hemorroides' => ['Hemorroides', 'text'],
            'extr_suprs' => ['Extremidades superiores', 'text'], 'extr_infrs' => ['Extremidades inferiores', 'text'], 'reflejos_ot' => ['Reflejos osteotendinosos', 'text'],
            'psiquismo' => ['Psiquismo', 'text'], 'sintoma_actual' => ['Síntoma actual', 'text'],
        ]],
        'laboratorio' => ['label' => 'Laboratorio y gabinete', 'source' => 'laboratorio', 'fields' => [
            'tipo_sanguineo' => ['Tipo sanguíneo', 'text'], 'bh' => ['Biometría hemática', 'text'], 'glicemia' => ['Glicemia', 'text'], 'colesterol' => ['Colesterol', 'text'],
            'tg' => ['Triglicéridos', 'text'], 'gral_orina' => ['General de orina', 'text'], 'vdrl' => ['VDRL', 'text'], 'hiv' => ['VIH', 'text'], 'pie' => ['PIE', 'text'],
            'pb_sang' => ['Plomo en sangre', 'text'], 'cadmio' => ['Cadmio', 'text'], 'b_mglobulin' => ['Beta 2 microglobulina', 'text'],
            'fosfata_acida' => ['Fosfatasa ácida', 'text'], 'fosfata_alcalina' => ['Fosfatasa alcalina', 'text'], 'fcr' => ['FCR', 'text'],
            'alcoholimetro' => ['Alcoholímetro', 'text'], 'espirometria' => ['Espirometría', 'text'], 'rx_torax' => ['Rx de tórax', 'text'],
            'porcentaje_silicosis' => ['% silicosis', 'text'], 'fracc' => ['Fracción', 'text'], 'col_lumbrosaca' => ['Columna lumbosacra', 'long'],
            'romberg' => ['Romberg', 'text'], 'babinsky_weil' => ['Babinski-Weil', 'text'], 'diag_laboratorio' => ['Diagnóstico de laboratorio', 'text'],
        ]],
        'esfuerzo' => ['label' => 'Prueba de esfuerzo', 'source' => 'prueba_esfuerzo', 'fields' => [
            'pulso_reposo' => ['Pulso en reposo', 'text'], 'pulso_inm_desp_esfzo' => ['Pulso inmediato al esfuerzo', 'text'],
            'pulso_un_min_desp' => ['Pulso 1 min después', 'text'], 'pulso_dos_min_desp' => ['Pulso 2 min después', 'text'],
            'resp_reposo' => ['Respiración en reposo', 'text'], 'resp_inm_desp_esfzo' => ['Respiración inmediata al esfuerzo', 'text'],
            'resp_un_min_desp' => ['Respiración 1 min después', 'text'], 'resp_dos_min_desp' => ['Respiración 2 min después', 'text'],
        ]],
        'dictamen' => ['label' => 'Diagnóstico y dictamen', 'source' => 'laboratorio', 'fields' => [
            'diagnostico' => ['Diagnóstico', 'long'], 'conclusiones' => ['Conclusiones', 'long'], 'edo_salud' => ['Estado de salud / aptitud', 'text'],
        ]],
        'resultado' => ['label' => 'Resultado', 'source' => 'resultados_historiales', 'fields' => [
            'resultado' => ['Resultado', 'text'], 'recomendacion' => ['Recomendación', 'text'], 'imss' => ['IMSS', 'text'],
        ]],
    ];

    /** Historial laboral: renglones repetibles. */
    public const WORK_HISTORY = ['lugar' => 'Lugar', 'tipo_trabajo' => 'Tipo de trabajo', 'tiempo' => 'Tiempo', 'cond_especiales' => 'Condiciones especiales'];

    public const EXAM_TYPES = ['ingreso' => 'Ingreso', 'periodico' => 'Periódico', 'externo' => 'Empresa externa'];

    /** Reglas de validación para los campos cifrados. */
    public static function rules(): array
    {
        $rules = ['data' => ['nullable', 'array'], 'work_history' => ['nullable', 'array', 'max:30']];
        foreach (self::SECTIONS as $section => $definition) {
            foreach ($definition['fields'] as $key => [, $type]) {
                $rules["data.$section.$key"] = match ($type) {
                    'number' => ['nullable', 'numeric', 'min:0', 'max:99999'],
                    'date' => ['nullable', 'date'],
                    'long' => ['nullable', 'string', 'max:5000'],
                    default => ['nullable', 'string', 'max:250'],
                };
            }
        }
        foreach (array_keys(self::WORK_HISTORY) as $key) {
            $rules["work_history.*.$key"] = ['nullable', 'string', 'max:250'];
        }

        return $rules;
    }

    /** Deja solo campos conocidos y con valor. */
    public static function clean(array $data, array $workHistory): array
    {
        $clean = [];
        foreach (self::SECTIONS as $section => $definition) {
            foreach (array_keys($definition['fields']) as $key) {
                $value = trim((string) ($data[$section][$key] ?? ''));
                if ($value !== '') {
                    $clean[$section][$key] = $value;
                }
            }
        }
        $rows = [];
        foreach ($workHistory as $row) {
            $row = array_filter(array_map(fn ($key) => trim((string) ($row[$key] ?? '')), array_combine(array_keys(self::WORK_HISTORY), array_keys(self::WORK_HISTORY))));
            if ($row !== []) {
                $rows[] = $row;
            }
        }
        if ($rows !== []) {
            $clean['trabajo'] = $rows;
        }

        return $clean;
    }
}
