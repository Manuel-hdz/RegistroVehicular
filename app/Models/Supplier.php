<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Supplier extends Model
{
    protected $fillable = [
        'rfc',
        'code',
        'business_name',
        'street',
        'exterior_number',
        'interior_number',
        'neighborhood',
        'postal_code',
        'city',
        'state',
        'phone',
        'phone_alt',
        'email',
        'email_alt',
        'contact_name',
        'supplies',
        'is_critical',
        'notes',
        'active',
        'legacy_source',
        'bank',
        'account_number',
        'clabe',
    ];

    /** Con BBVA se paga a número de cuenta; con cualquier otro banco, a CLABE interbancaria. */
    public const BBVA = 'BBVA Bancomer';

    public const BANKS = [self::BBVA, 'Banamex', 'Banorte', 'Santander', 'HSBC', 'Scotiabank', 'Inbursa', 'BanBajío', 'Banregio',
        'Afirme', 'BanCoppel', 'Banco Azteca', 'Multiva', 'Monex', 'Otro'];

    /**
     * Carga banco y cuenta/CLABE desde filas [rfc, bank, account_number, clabe]. Solo llena
     * proveedores sin banco (lo capturado no se pisa) y revisa cada dato. Sin $apply no guarda.
     */
    public static function importBanks(array $rows, bool $apply): array
    {
        $key = fn (?string $rfc) => strtoupper(preg_replace('/\s+/', '', (string) $rfc) ?? '');
        $suppliers = self::query()->get()->keyBy(fn (self $supplier) => $key($supplier->rfc));
        $summary = ['cargado' => 0, 'ya tenía banco' => 0, 'no existe' => 0, 'dato inválido' => 0];

        $run = function () use ($rows, $suppliers, $key, $apply, &$summary) {
            foreach ($rows as $row) {
                $row = is_array($row) ? $row : [];
                $supplier = $suppliers->get($key($row['rfc'] ?? ''));
                $bank = $row['bank'] ?? null;
                $isBbva = $bank === self::BBVA;
                $valid = in_array($bank, self::BANKS, true) && ($isBbva
                    ? preg_match('/^\d{10}$/', (string) ($row['account_number'] ?? '')) === 1
                    : self::validClabe((string) ($row['clabe'] ?? '')));

                $result = ! $supplier ? 'no existe' : (! $valid ? 'dato inválido' : (filled($supplier->bank) ? 'ya tenía banco' : 'cargado'));
                $summary[$result]++;
                if ($result === 'cargado' && $apply) {
                    $supplier->update([
                        'bank' => $bank,
                        'account_number' => $isBbva ? $row['account_number'] : null,
                        'clabe' => $isBbva ? null : $row['clabe'],
                    ]);
                }
            }
        };
        $apply ? DB::transaction($run) : $run();

        return $summary;
    }

    /** Dígito verificador de la CLABE (Banxico): pesos 3, 7, 1 sobre los primeros 17 dígitos. */
    public static function validClabe(string $clabe): bool
    {
        if (! preg_match('/^\d{18}$/', $clabe)) {
            return false;
        }
        $sum = 0;
        for ($i = 0; $i < 17; $i++) {
            $sum += ((int) $clabe[$i] * [3, 7, 1][$i % 3]) % 10;
        }

        return (10 - $sum % 10) % 10 === (int) $clabe[17];
    }

    protected $casts = [
        'is_critical' => 'boolean',
        'active' => 'boolean',
    ];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(SupplierEvaluation::class)->latest('evaluated_on')->latest('id');
    }

    public function latestEvaluation(): HasOne
    {
        return $this->hasOne(SupplierEvaluation::class)->latestOfMany('evaluated_on');
    }

    public function getAddressAttribute(): string
    {
        $street = trim(implode(' ', array_filter([
            $this->street,
            $this->exterior_number,
            $this->interior_number ? 'Int. '.$this->interior_number : null,
        ])));

        return implode(', ', array_filter([
            $street ?: null,
            $this->neighborhood ? 'Col. '.$this->neighborhood : null,
            $this->postal_code ? 'C.P. '.$this->postal_code : null,
            $this->city,
            $this->state,
        ]));
    }
}
