<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentCustody extends Model
{
    public const TYPE_LABELS = [
        'laptop' => 'Laptops',
        'celular' => 'Celulares',
        'lampara' => 'Lámparas',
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
        'personnel_id',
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

    /** Cómo va la firma: en línea, en papel (escaneado) o pendiente. */
    public function signatureLabel(): string
    {
        return $this->signed_at ? 'Firmado' : ($this->physical_record_path ? 'Escaneado' : 'Pendiente');
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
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
