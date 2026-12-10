<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Equipos de la red de Tailscale leídos de su API oficial con un cliente OAuth de solo lectura (Devices: Core, Read).
 * El cliente OAuth no vence; como alternativa acepta una clave de API (TAILSCALE_API_KEY), que vence en máximo 90 días. Se guarda en caché un minuto.
 */
class TailscaleNetwork
{
    private const CACHE_KEY = 'tailscale.devices';

    private const API = 'https://api.tailscale.com/api/v2';

    /** Sin contacto con Tailscale en este tiempo cuenta como fuera de línea (si la API no trae connectedToControl). */
    public const ONLINE_MINUTES = 5;

    public function configured(): bool
    {
        return filled(config('services.tailscale.api_key'))
            || (filled(config('services.tailscale.client_id')) && filled(config('services.tailscale.client_secret')));
    }

    /** @return array{devices: array<int, array>, fetched_at: string} */
    public function devices(bool $refresh = false): array
    {
        if ($refresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, now()->addMinute(), fn () => ['devices' => $this->fetch(), 'fetched_at' => now()->toDateTimeString()]);
    }

    private function fetch(): array
    {
        $response = Http::withToken($this->token())->acceptJson()->timeout(20)
            ->get(self::API.'/tailnet/'.rawurlencode(config('services.tailscale.tailnet') ?: '-').'/devices', ['fields' => 'all']);
        if ($response->failed()) {
            throw new RuntimeException('Tailscale respondió '.$response->status().': '.($response->json('message') ?? 'sin detalle'));
        }

        return collect($response->json('devices', []))->map(function (array $d) {
            $lastSeen = filled($d['lastSeen'] ?? null) ? Carbon::parse($d['lastSeen'])->setTimezone(config('app.timezone')) : null;
            $expires = ! ($d['keyExpiryDisabled'] ?? false) && filled($d['expires'] ?? null) && ! str_starts_with($d['expires'], '0001')
                ? Carbon::parse($d['expires'])->setTimezone(config('app.timezone')) : null;
            $enabled = $d['enabledRoutes'] ?? [];

            return [
                'name' => $d['hostname'] ?? strtok((string) ($d['name'] ?? ''), '.'),
                'dns' => $d['name'] ?? null,
                'ip' => collect($d['addresses'] ?? [])->first(fn ($ip) => str_contains($ip, '.')),
                'os' => trim(($d['os'] ?? '').' '.strtok((string) ($d['clientVersion'] ?? ''), '-')),
                'update' => (bool) ($d['updateAvailable'] ?? false),
                'online' => $d['connectedToControl'] ?? ($lastSeen?->gt(now()->subMinutes(self::ONLINE_MINUTES)) ?? false),
                'last_seen' => $lastSeen,
                'expires' => $expires,
                'authorized' => (bool) ($d['authorized'] ?? true),
                'user' => $d['user'] ?? null,
                'tags' => array_map(fn ($t) => str_replace('tag:', '', $t), $d['tags'] ?? []),
                // Subredes (VLAN) que anuncia; las no aprobadas en la consola no se enrutan.
                'routes' => array_map(fn ($r) => ['cidr' => $r, 'enabled' => in_array($r, $enabled, true)],
                    array_values(array_filter($d['advertisedRoutes'] ?? [], fn ($r) => ! in_array($r, ['0.0.0.0/0', '::/0'], true)))),
                'exit_node' => in_array('0.0.0.0/0', $d['advertisedRoutes'] ?? [], true),
            ];
        })->sortBy([['online', 'asc'], ['name', 'asc']])->values()->all();
    }

    private function token(): string
    {
        // shortcut: la clave de API vence (máximo 90 días); cuando la cuenta tenga clientes OAuth, usar esos.
        if (filled($key = config('services.tailscale.api_key'))) {
            return $key;
        }

        return Cache::remember('tailscale.token', now()->addMinutes(50), function () {
            $response = Http::asForm()->timeout(20)->post(self::API.'/oauth/token', [
                'client_id' => config('services.tailscale.client_id'),
                'client_secret' => config('services.tailscale.client_secret'),
            ]);
            if ($response->failed() || blank($response->json('access_token'))) {
                throw new RuntimeException('No se pudo entrar a Tailscale ('.$response->status().'): revisa TAILSCALE_OAUTH_CLIENT_ID y TAILSCALE_OAUTH_CLIENT_SECRET.');
            }

            return $response->json('access_token');
        });
    }
}
