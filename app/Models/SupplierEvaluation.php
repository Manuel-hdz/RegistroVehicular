<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SupplierEvaluation extends Model
{
    /** Criterios y puntos tal como los usaba SISAD (máximo 18). */
    public const CRITERIA = [
        'delivery_points' => ['Tiempo de entrega', [6 => 'Satisfactorio (86-100 %)', 4 => 'En desarrollo (51-85 %)', 2 => 'No satisfactorio (50 % o menos)']],
        'quality_points' => ['Producto / servicio', [6 => 'Satisfactorio (81-100 %)', 4 => 'Confiable condicionado (61-80 %)', 2 => 'En desarrollo (60 % o menos)']],
        'certificate_points' => ['Certificado de calidad', [6 => 'Enviado', 0 => 'No enviado']],
    ];

    public const MAX_POINTS = 18;

    protected $fillable = [
        'supplier_id', 'period_start', 'period_end', 'delivery_points', 'quality_points', 'certificate_points',
        'total_points', 'comments', 'evaluated_on', 'evaluated_by_user_id', 'legacy_source',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'evaluated_on' => 'date',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function evaluatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by_user_id');
    }

    public function label(string $criterion): string
    {
        return self::CRITERIA[$criterion][1][$this->{$criterion}] ?? $this->{$criterion}.' pts';
    }

    /**
     * Carga evaluaciones exportadas de SISAD (filas con rfc, periodo "dd/mm/aaaa - dd/mm/aaaa",
     * puntos, comentarios y fecha). Liga por RFC y no duplica. Sin $apply no guarda.
     */
    public static function importSisad(array $rows, bool $apply): array
    {
        $key = fn (?string $rfc) => strtoupper(preg_replace('/\s+/', '', (string) $rfc) ?? '');
        $suppliers = Supplier::query()->pluck('id', 'rfc')->mapWithKeys(fn ($id, $rfc) => [$key($rfc) => $id]);
        $date = fn (?string $value) => preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', trim((string) $value), $m) && checkdate($m[2], $m[1], $m[3])
            ? Carbon::create($m[3], $m[2], $m[1])->toDateString() : null;
        $summary = ['cargada' => 0, 'ya estaba' => 0, 'proveedor no existe' => 0, 'dato inválido' => 0];

        $run = function () use ($rows, $suppliers, $key, $date, $apply, &$summary) {
            foreach ($rows as $row) {
                $row = is_array($row) ? $row : [];
                $supplierId = $suppliers->get($key($row['rfc'] ?? ''));
                [$start, $end] = array_pad(array_map($date, explode('-', (string) ($row['periodo'] ?? ''), 2)), 2, null);
                $points = [
                    'delivery_points' => (int) ($row['tiempo_entrega'] ?? -1),
                    'quality_points' => (int) ($row['servicio_producto'] ?? -1),
                    'certificate_points' => (int) ($row['cert_calidad_prod'] ?? -1),
                ];
                $evaluatedOn = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($row['fecha_evaluacion'] ?? '')) ? $row['fecha_evaluacion'] : null;
                $valid = $evaluatedOn && collect($points)->every(fn ($value, $criterion) => array_key_exists($value, self::CRITERIA[$criterion][1]));

                if (! $supplierId) {
                    $summary['proveedor no existe']++;
                    continue;
                }
                if (! $valid) {
                    $summary['dato inválido']++;
                    continue;
                }
                $attributes = ['supplier_id' => $supplierId, 'evaluated_on' => $evaluatedOn, 'period_start' => $start, 'period_end' => $end] + $points;
                $exists = self::query()->where(['supplier_id' => $supplierId] + $points)->whereDate('evaluated_on', $evaluatedOn)
                    ->where(fn ($query) => $start ? $query->whereDate('period_start', $start) : $query->whereNull('period_start'))
                    ->exists();
                if ($exists) {
                    $summary['ya estaba']++;
                    continue;
                }
                $summary['cargada']++;
                if ($apply) {
                    self::create($attributes + [
                        'total_points' => array_sum($points),
                        'comments' => trim((string) ($row['comentarios'] ?? '')) ?: null,
                        'legacy_source' => 'sisad',
                    ]);
                }
            }
        };
        $apply ? DB::transaction($run) : $run();

        return $summary;
    }
}
