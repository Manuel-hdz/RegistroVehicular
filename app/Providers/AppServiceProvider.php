<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SystemAudit;
use Illuminate\Auth\Events\CurrentDeviceLogout;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Pagination\Paginator;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * En Hostinger la raíz web es la del proyecto (index.php fuera de public/), así que los archivos
     * de public/ se sirven en /public/...; con `php artisan serve` la raíz es public/.
     */
    public static function publicAsset(string $path): string
    {
        $servedFromPublic = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(public_path('index.php'));

        return asset(($servedFromPublic ? '' : 'public/').ltrim($path, '/'));
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SystemAudit::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Para compatibilidad con MySQL con límite de índice 767 bytes
        Schema::defaultStringLength(191);

        // El sistema usa Bootstrap: sin esto la paginación sale con el estilo de Tailwind (flechas gigantes).
        Paginator::useBootstrapFive();

        // @publicAsset('images/x.png'): URL de un archivo de public/ que funciona en Hostinger y en local.
        \Illuminate\Support\Facades\Mail::extend('graph', fn () => new \App\Mail\GraphTransport());
        \Illuminate\Support\Facades\Blade::directive('publicAsset', fn (string $path) => "<?php echo e(\\App\\Providers\\AppServiceProvider::publicAsset($path)); ?>");

        foreach (['created', 'updated', 'deleted'] as $action) {
            Event::listen('eloquent.'.$action.': *', function (string $event, array $payload) use ($action): void {
                app(SystemAudit::class)->modelChanged($action, $payload[0]);
            });
        }
        DB::listen(fn ($event) => app(SystemAudit::class)->databaseChanged($event));
        foreach ([TransactionCommitted::class, TransactionRolledBack::class] as $eventClass) {
            Event::listen($eventClass, function ($event): void {
                app(SystemAudit::class)->transactionFinished(
                    $event->connectionName, $event->connection->transactionLevel(), $event instanceof TransactionRolledBack
                );
            });
        }
        $this->app->terminating(fn () => app(SystemAudit::class)->flush());
        foreach ([JobProcessed::class, JobExceptionOccurred::class] as $eventClass) {
            Event::listen($eventClass, fn () => app(SystemAudit::class)->flush());
        }
        Event::listen(MessageLogged::class, fn ($event) => app(SystemAudit::class)->messageLogged($event));
        Event::listen(Login::class, function (Login $event): void {
            app(SystemAudit::class)->record('login', 'Inicio de sesión.', [], $event->user instanceof User ? $event->user : null);
        });
        Event::listen([Logout::class, CurrentDeviceLogout::class], function (Logout|CurrentDeviceLogout $event): void {
            app(SystemAudit::class)->record('logout', 'Cierre de sesión.', [], $event->user instanceof User ? $event->user : null);
        });
        Event::listen(Failed::class, function (Failed $event): void {
            app(SystemAudit::class)->record('login_failed', $event->user?->active === false ? 'Acceso rechazado: usuario inactivo.' : 'Credenciales rechazadas.', [
                'metadata' => ['attempted_username' => $event->credentials['username'] ?? null],
            ], $event->user instanceof User ? $event->user : null);
        });
    }
}
