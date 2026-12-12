<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentCustody extends Model
{
    public const TYPE_LABELS = [
        'laptop' => 'Laptops',
        'celular' => 'Celulares',
        'lampara' => 'Lamparas',
        'epp' => 'EPP',
    ];

    public const TYPE_SINGULAR = [
        'laptop' => 'Laptop',
        'celular' => 'Celular',
        'lampara' => 'Lámpara',
        'epp' => 'EPP',
    ];

    public const CONDITIONS = ['Nuevo', 'Bueno', 'Regular', 'Con detalles'];

    protected $fillable = [
        'equipment_type',
        'brand',
        'model',
        'serial_number',
        'accessories',
        'assigned_at',
        'responsible',
        'position',
        'department',
        'employee_number',
        'physical_condition',
        'observations',
        'sign_token',
        'systems_signature_path',
        'signature_path',
        'signed_at',
        'signed_ip',
        'signed_document_path',
        'registered_by_user_id',
        'registered_by_username',
        'notification_email',
        'physical_record_path',
        'cancelled_at',
        'cancelled_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'date',
            'cancelled_at' => 'datetime',
            'signed_at' => 'datetime',
        ];
    }

    public static function typeLabels(): array
    {
        return self::TYPE_LABELS;
    }

    public function folio(): string
    {
        return str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /** Firma guardada como data URI para incrustarla en el documento sin otra ruta. */
    public static function signatureDataUri(?string $path): ?string
    {
        if (! $path || ! \Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($path));
    }

    /** Guarda una firma dibujada (data URI PNG); devuelve la ruta o null si no es un PNG válido. */
    public static function storeSignature(?string $dataUri, string $name): ?string
    {
        $prefix = 'data:image/png;base64,';
        if (! is_string($dataUri) || ! str_starts_with($dataUri, $prefix)) {
            return null;
        }
        $png = base64_decode(substr($dataUri, strlen($prefix)), true);
        if ($png === false || ! str_starts_with($png, "\x89PNG\r\n\x1a\n")) {
            return null;
        }
        $path = 'equipment-custodies/signatures/'.$name.'-'.\Illuminate\Support\Str::uuid().'.png';
        \Illuminate\Support\Facades\Storage::disk('local')->put($path, $png);

        return $path;
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_user_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }
}
