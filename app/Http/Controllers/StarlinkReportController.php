<?php

namespace App\Http\Controllers;

use App\Models\StarlinkReading;
use App\Models\StarlinkTerminal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Recibe lo que manda el agente de cada sitio: la respuesta de la antena a get_status tal como la da grpcurl
 * ({"dishGetStatus": {...}}), o {"error": "..."} si la antena no respondió. Cada antena tiene su propia clave.
 */
class StarlinkReportController extends Controller
{
    private const HISTORY_DAYS = 30;

    public function store(Request $request): JsonResponse
    {
        $terminal = StarlinkTerminal::where('token_hash', hash('sha256', (string) $request->bearerToken()))->first();
        abort_if($request->bearerToken() === null || $terminal === null, 401, 'Clave de antena inválida.');

        $status = $request->input('dishGetStatus');
        $number = fn ($value, float $max) => is_numeric($value) ? max(0, min((float) $value, $max)) : null;
        $values = is_array($status) ? [
            // Sin "outage" la antena está conectada; con él, la causa del corte (NO_SATS, OBSTRUCTED, BOOTING...).
            'state' => mb_substr((string) (data_get($status, 'outage.cause') ?? self::connectedOrState($status)), 0, 60),
            'latency_ms' => $number($status['popPingLatencyMs'] ?? null, 99999),
            'drop_rate' => $number($status['popPingDropRate'] ?? null, 1),
            'obstruction' => $number(data_get($status, 'obstructionStats.fractionObstructed'), 1),
            'downlink_bps' => ($v = $number($status['downlinkThroughputBps'] ?? null, 1e12)) === null ? null : (int) $v,
            'uplink_bps' => ($v = $number($status['uplinkThroughputBps'] ?? null, 1e12)) === null ? null : (int) $v,
        ] : ['state' => 'ANTENA SIN RESPUESTA', 'latency_ms' => null, 'drop_rate' => null, 'obstruction' => null, 'downlink_bps' => null, 'uplink_bps' => null];

        $terminal->update($values + ['last_report_at' => now()] + (is_array($status) ? [
            'dish_id' => mb_substr((string) data_get($status, 'deviceInfo.id'), 0, 80) ?: $terminal->dish_id,
            'software_version' => mb_substr((string) data_get($status, 'deviceInfo.softwareVersion'), 0, 120) ?: $terminal->software_version,
            'uptime_s' => is_numeric(data_get($status, 'deviceState.uptimeS')) ? (int) data_get($status, 'deviceState.uptimeS') : null,
            'alerts' => array_keys(array_filter((array) ($status['alerts'] ?? []), fn ($on) => $on === true)),
        ] : []));
        $terminal->readings()->create($values + ['reported_at' => now()]);
        StarlinkReading::where('reported_at', '<', now()->subDays(self::HISTORY_DAYS))->delete();

        return response()->json(['ok' => true, 'antena' => $terminal->name, 'estado' => $values['state']]);
    }

    private static function connectedOrState(array $status): string
    {
        // Firmware anterior trae "state" (CONNECTED, SEARCHING...); el actual solo trae "outage" cuando hay corte.
        return isset($status['state']) && $status['state'] !== 'CONNECTED' ? (string) $status['state'] : StarlinkTerminal::CONNECTED;
    }
}
