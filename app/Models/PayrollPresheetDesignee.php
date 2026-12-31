<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Usuario designado por RH para capturar la pre-nómina de una unidad. */
class PayrollPresheetDesignee extends Model
{
    protected $fillable = ['hr_unit_id', 'user_id', 'email'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(HrUnit::class, 'hr_unit_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** RH, Sistemas y Gerencia ven todas las unidades; los demás, solo donde están designados. */
    public static function seesAll(User $user): bool
    {
        return $user->hasFullModuleAccess('prenomina') || $user->isHomeModule('prenomina')
            || $user->belongsToDepartment(...config('modules.read_all_departments', []));
    }

    /** Unidades activas cuya pre-nómina puede ver el usuario. */
    public static function units(User $user): Builder
    {
        return HrUnit::where('active', true)->orderBy('name')
            ->when(! self::seesAll($user), fn ($q) => $q->whereIn('id', self::where('user_id', $user->id)->select('hr_unit_id')));
    }
}
