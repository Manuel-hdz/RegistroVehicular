<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Directorio de la organización leído de Microsoft 365 (Microsoft Graph) con las credenciales de una app de Entra.
 * Solo cuentas activas, miembros (no invitados) y con correo; se guarda en caché una hora.
 */
class MicrosoftDirectory
{
    private const CACHE_KEY = 'ms-directory.users';

    public function configured(): bool
    {
        $config = config('services.microsoft_graph');

        return filled($config['tenant_id'] ?? null) && filled($config['client_id'] ?? null) && filled($config['client_secret'] ?? null);
    }

    /** @return array{users: array<int, array>, fetched_at: string} */
    public function all(bool $refresh = false): array
    {
        if ($refresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, now()->addHour(), fn () => [
            'users' => $this->fetch(),
            'fetched_at' => now()->toDateTimeString(),
        ]);
    }

    /** Contactos para sugerir correos. Es solo una ayuda: si Microsoft 365 falla, la pantalla abre sin sugerencias. */
    public function suggestions(): array
    {
        if (! $this->configured() || Cache::has(self::CACHE_KEY.'.down')) {
            return [];
        }

        try {
            return array_map(fn ($user) => ['name' => $user['name'], 'email' => $user['email'], 'title' => $user['title']], $this->all()['users']);
        } catch (\Throwable $exception) {
            report($exception);
            Cache::put(self::CACHE_KEY.'.down', true, now()->addMinutes(5)); // no esperar a Microsoft en cada visita

            return [];
        }
    }

    private function fetch(): array
    {
        $url = 'https://graph.microsoft.com/v1.0/users?'.http_build_query([
            '$filter' => 'accountEnabled eq true',
            '$select' => 'id,displayName,givenName,surname,mail,userPrincipalName,jobTitle,department,officeLocation,businessPhones,mobilePhone,userType',
            '$top' => 999,
        ]);
        $token = $this->token();
        $users = [];

        while ($url) {
            $response = Http::withToken($token)->acceptJson()->timeout(20)->get($url);
            if ($response->failed()) {
                throw new RuntimeException('Microsoft 365 respondió '.$response->status().': '.($response->json('error.message') ?? 'sin detalle'));
            }
            foreach ($response->json('value', []) as $user) {
                if (($user['userType'] ?? 'Member') !== 'Member' || blank($user['mail'] ?? null)) {
                    continue; // invitados y cuentas sin buzón (salas, servicios) no van al directorio
                }
                $users[] = [
                    'name' => trim($user['displayName'] ?? ''),
                    'email' => mb_strtolower($user['mail']),
                    'title' => $user['jobTitle'] ?? null,
                    'department' => $user['department'] ?? null,
                    'office' => $user['officeLocation'] ?? null,
                    'phones' => array_values(array_filter($user['businessPhones'] ?? [])),
                    'mobile' => $user['mobilePhone'] ?? null,
                ];
            }
            $url = $response->json()['@odata.nextLink'] ?? null; // la clave lleva punto: no usar notación de puntos
        }

        usort($users, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return $users;
    }

    public function token(): string
    {
        $config = config('services.microsoft_graph');
        $response = Http::asForm()->timeout(20)->post('https://login.microsoftonline.com/'.$config['tenant_id'].'/oauth2/v2.0/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'scope' => 'https://graph.microsoft.com/.default',
        ]);

        if ($response->failed() || blank($response->json('access_token'))) {
            throw new RuntimeException('No se pudo iniciar sesión en Microsoft 365: '.($response->json('error_description') ?? $response->status()));
        }

        return $response->json('access_token');
    }
}
