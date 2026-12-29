<?php

namespace App\Support;

use App\Mail\FindingAlertMail;
use App\Models\AppSetting;
use App\Models\CostCenter;
use App\Models\Movement;
use Illuminate\Support\Facades\Mail;

/** Avisos por correo de hallazgos y traspasos; los destinatarios se capturan en Configuración › Notificaciones. */
class FindingAlert
{
    public const VEHICLES = 'vehiculos';

    public const SAFETY = 'seguridad';

    public const MATERIAL = 'material';

    /** Tipo de aviso => [título, cuándo se envía]. Agregar uno aquí lo muestra en la pantalla de configuración. */
    public const KINDS = [
        self::VEHICLES => ['Golpes y hallazgos en vehículos', 'Cuando Vigilancia marca algo mal en la revisión de una unidad (golpe, llantas, luces, cristales…) al salir, al regresar con algo que no tenía, o al llegar de otro centro de costos.'],
        self::MATERIAL => ['Material sin pase de salida', 'Cuando Vigilancia marca, al registrar una salida, que la unidad lleva material sin pase.'],
        self::SAFETY => ['Hallazgos de Seguridad', 'Cuando se registran anomalías nuevas en un recorrido de Seguridad.'],
    ];

    /** Los traspasos tienen una lista de correos por almacén de destino: traspaso_{id del centro de costos}. */
    public static function transferKind(int $costCenterId): string
    {
        return 'traspaso_'.$costCenterId;
    }

    /** @return array<string, array{0: string, 1: string}> todos los tipos, con uno por almacén activo que puede recibir traspasos */
    public static function kinds(): array
    {
        return self::KINDS + CostCenter::where('active', true)->orderBy('name')->get(['id', 'name'])
            ->mapWithKeys(fn ($center) => [self::transferKind($center->id) => ['Traspasos a '.$center->name, 'Cuando otro almacén registra un traspaso de material hacia '.$center->name.'.']])->all();
    }

    public static function settingKey(string $kind): string
    {
        return 'alert_emails_'.$kind;
    }

    /** @return array<int, string> */
    public static function recipients(string $kind): array
    {
        return self::parse(AppSetting::get(self::settingKey($kind)));
    }

    /** Separa correos escritos con coma, punto y coma, espacio o salto de línea. */
    public static function parse(?string $emails): array
    {
        return array_values(array_unique(preg_split('/[\s,;]+/', mb_strtolower((string) $emails), -1, PREG_SPLIT_NO_EMPTY)));
    }

    /**
     * Envía el aviso después de responder al usuario: una falla del correo se anota en el registro y nunca impide guardar.
     *
     * @param  array<string, ?string>  $rows  dato => valor; los vacíos se omiten
     * @param  array<string, string>  $links  texto => dirección
     */
    public static function send(string $kind, string $subject, array $rows, array $links = []): void
    {
        if (! $to = self::recipients($kind)) {
            return;
        }
        $mail = new FindingAlertMail($subject, array_filter($rows, 'filled'), $links);
        defer(fn () => rescue(fn () => Mail::to($to)->send($mail)));
    }

    /** Aviso de la revisión de una unidad; sin nada marcado no se envía. */
    public static function vehicle(string $moment, string $unit, array $issues, array $rows, array $links): void
    {
        if (! $issues) {
            return;
        }
        $labels = implode(', ', array_map(fn ($key) => Movement::INSPECTION_ITEMS[$key] ?? $key, $issues));
        self::send(self::VEHICLES, (in_array('golpe', $issues, true) ? 'Golpe' : 'Hallazgo').' en '.$unit.' — '.$moment,
            ['Unidad' => $unit, 'Hallazgos' => $labels] + $rows, $links + ['Ver Movimientos' => route('movements.index')]);
    }
}
