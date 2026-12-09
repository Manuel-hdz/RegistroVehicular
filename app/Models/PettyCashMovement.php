<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PettyCashMovement extends Model
{
    public const STATUSES = ['open' => 'Por comprobar', 'settled' => 'Comprobado'];

    protected $fillable = [
        'petty_cash_fund_id',
        'number',
        'given_on',
        'responsible',
        'department',
        'description',
        'amount_given',
        'amount_spent',
        'amount_returned',
        'invoice_reference',
        'status',
        'settled_on',
        'created_by_user_id',
        'settled_by_user_id',
    ];

    protected $casts = [
        'given_on' => 'date',
        'settled_on' => 'date',
        'amount_given' => 'decimal:2',
        'amount_spent' => 'decimal:2',
        'amount_returned' => 'decimal:2',
    ];

    public function fund(): BelongsTo
    {
        return $this->belongsTo(PettyCashFund::class, 'petty_cash_fund_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }
}
