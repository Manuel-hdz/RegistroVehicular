<?php

namespace App\Services\Payroll;

use App\Models\PayrollSlip;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Archivo TXT de dispersión de nómina de BBVA («layout 108»: 108 posiciones por renglón, sin encabezado).
 * Los campos son los que ya generaba el SISAD: consecutivo 9, RFC 16, tipo de cuenta 2, cuenta 20, importe en centavos 15, nombre 40, banco 3, plaza 3.
 */
class BbvaPayrollFile
{
    /** Tipo de cuenta, número, banco y plaza; o el motivo por el que no se puede usar. */
    public static function account(?string $value): array|string
    {
        $number = preg_replace('/[\s-]/', '', (string) $value);
        if ($number === '') {
            return 'sin cuenta';
        }
        if (! ctype_digit($number)) {
            return 'la cuenta tiene letras o signos';
        }
        if (strlen($number) === 10) {
            return ['type' => '99', 'number' => $number, 'bank' => '001', 'plaza' => '001'];
        }
        if (strlen($number) !== 18) {
            return 'la cuenta tiene '.strlen($number).' dígitos (BBVA usa 10; otro banco, CLABE de 18)';
        }
        if (! self::validClabe($number)) {
            return 'la CLABE no es válida';
        }
        if (str_starts_with($number, '012')) { // CLABE de BBVA: la cuenta son los 10 dígitos antes del verificador.
            return ['type' => '99', 'number' => substr($number, 7, 10), 'bank' => '001', 'plaza' => '001'];
        }

        return ['type' => '40', 'number' => $number, 'bank' => substr($number, 0, 3), 'plaza' => substr($number, 3, 3)];
    }

    private static function validClabe(string $clabe): bool
    {
        $sum = 0;
        foreach (str_split(substr($clabe, 0, 17)) as $i => $digit) {
            $sum += ((int) $digit * [3, 7, 1][$i % 3]) % 10;
        }

        return (10 - $sum % 10) % 10 === (int) $clabe[17];
    }

    /**
     * Separa a quienes cobran por banco en cuentas BBVA, otros bancos y los que no pueden ir en el archivo.
     *
     * @param  Collection<int, PayrollSlip>  $slips
     * @return array{bbva: Collection, otros: Collection, rechazados: Collection}
     */
    public static function groups(Collection $slips): array
    {
        $rows = $slips->filter(fn ($slip) => $slip->bank_amount > 0)->map(fn ($slip) => ['slip' => $slip, 'account' => self::account($slip->account_number)])->values();

        return [
            'bbva' => $rows->filter(fn ($row) => is_array($row['account']) && $row['account']['type'] === '99')->values(),
            'otros' => $rows->filter(fn ($row) => is_array($row['account']) && $row['account']['type'] === '40')->values(),
            'rechazados' => $rows->filter(fn ($row) => is_string($row['account']))->values(),
        ];
    }

    public static function render(Collection $rows): string
    {
        return $rows->values()->map(fn ($row, $i) => str_pad((string) ($i + 1), 9, '0', STR_PAD_LEFT)
            .self::text($row['slip']->rfc, 16)
            .$row['account']['type']
            .str_pad($row['account']['number'], 20)
            .str_pad((string) (int) round($row['slip']->bank_amount * 100), 15, '0', STR_PAD_LEFT)
            .self::text($row['slip']->name, 40)
            .$row['account']['bank'].$row['account']['plaza']."\r\n")->implode('');
    }

    /** Mayúsculas sin acentos, Ñ ni signos, a lo ancho exacto. */
    private static function text(?string $value, int $width): string
    {
        $keep = $width === 16 ? '' : ' ';
        $clean = trim(preg_replace('/ +/', ' ', preg_replace('/[^A-Z0-9 ]/', $keep, Str::upper(Str::ascii((string) $value)))));

        return str_pad(substr($clean, 0, $width), $width);
    }
}
