<?php

namespace App\Support;

use App\Models\Commitment;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/** Videotutoriales de config/tutoriales.php, filtrados por los permisos del usuario. */
class Tutorials
{
    public static function path(string $slug): string
    {
        return 'tutoriales/'.$slug.'.mp4';
    }

    public static function uploaded(string $slug): bool
    {
        return Storage::disk('local')->exists(self::path($slug));
    }

    public static function allows(User $user, array $tutorial): bool
    {
        if (($tutorial['vigilancia'] ?? true) === false && $user->isGuard()) {
            return false;
        }

        // Las mismas condiciones con que App\Support\Navigation muestra cada pantalla.
        $screen = match ($tutorial['solo'] ?? null) {
            null => true,
            'chat' => $user->canUseChat(),
            'equipo' => $user->managedTeamModules() !== [],
            'compromisos' => Commitment::hasAccess($user),
            'sistemas' => $user->isSystemsUser() && $user->canAccessSection('configuracion'),
            'superadmin' => $user->role === 'superadmin',
        };

        return $screen && ($tutorial['permiso'] === null || $user->canPerform(...$tutorial['permiso']));
    }

    /** Los que el usuario puede ver y ya tienen su video, por clave. */
    public static function for(User $user): array
    {
        return array_filter(config('tutoriales.videos'), fn (array $tutorial, string $slug) => self::allows($user, $tutorial) && self::uploaded($slug), ARRAY_FILTER_USE_BOTH);
    }

    /** Los de la pantalla actual, para el botón "?". */
    public static function forCurrentScreen(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return array_filter(config('tutoriales.videos'), fn (array $tutorial, string $slug) => request()->routeIs(...explode('|', $tutorial['pantallas']))
            && self::allows($user, $tutorial) && self::uploaded($slug), ARRAY_FILTER_USE_BOTH);
    }
}
