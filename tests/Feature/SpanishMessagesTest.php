<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Sin RefreshDatabase: las páginas de error deben abrir aunque la base no responda. */
class SpanishMessagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false, 'database.connections.sqlite.database' => '/no/existe.sqlite']);
        DB::purge();
    }

    public static function codes(): array
    {
        return [[401, 'Necesitas iniciar sesión'], [402, 'Pago requerido'], [403, 'Sin permiso'], [404, 'Página no encontrada'],
            [405, 'Acción no disponible'], [419, 'La página caducó'], [422, 'No se pudo completar'], [429, 'Demasiados intentos'],
            [500, 'Error del servidor'], [502, 'No se pudo completar'], [503, 'Sistema en mantenimiento']];
    }

    #[DataProvider('codes')]
    public function test_error_pages_are_in_spanish(int $code, string $title): void
    {
        Route::get('/falla', fn () => abort($code));
        Route::get('/falla-con-mensaje', fn () => abort($code, 'La nómina ya está cerrada.'));

        $this->get('/falla')->assertStatus($code)->assertSee($title)->assertSee('Error '.$code)->assertSee('Ir al inicio');
        $this->get('/falla-con-mensaje')->assertStatus($code)->assertSee($title)->assertSee('La nómina ya está cerrada.');
    }

    public function test_error_pages_hide_framework_and_technical_messages(): void
    {
        Route::get('/interna', fn () => throw new \RuntimeException('SQLSTATE dato interno'));
        Route::get('/base', fn () => DB::table('users')->get());

        $this->get('/interna')->assertStatus(500)->assertSee('Error del servidor')->assertDontSee('SQLSTATE');
        $this->get('/base')->assertStatus(500)->assertSee('Error del servidor')->assertDontSee('SQLSTATE');
        $this->get('/no-hay-tal-pagina')->assertNotFound()->assertSee('La dirección no existe')->assertDontSee('could not be found');
        $this->post('/interna')->assertStatus(405)->assertSee('Acción no disponible')->assertDontSee('not supported');
        $this->assertStringContainsString('Sistema en mantenimiento', view('errors::503')->render()); // artisan down --render
    }

    public function test_validation_and_pagination_are_in_spanish(): void
    {
        $messages = Validator::make(
            ['hire_date' => '2020-01-01', 'birth_date' => '2999-01-01', 'ends_on' => '2020-01-01', 'starts_on' => '2021-01-01', 'materials' => [['quantity' => 'x']]],
            ['employee_number' => 'required', 'hire_date' => 'after_or_equal:2026-12-15', 'birth_date' => 'before_or_equal:today',
                'ends_on' => 'after:starts_on', 'materials.*.quantity' => 'numeric'],
        )->errors()->all();

        $this->assertSame([
            'El campo número de empleado es obligatorio.',
            'El campo fecha de ingreso debe ser una fecha posterior o igual a 15/12/2026.',
            'El campo fecha de nacimiento debe ser una fecha anterior o igual a hoy.',
            'El campo fecha de fin debe ser una fecha posterior a fecha de inicio.',
            'El campo cantidad debe ser un número.',
        ], $messages);

        $html = (string) (new LengthAwarePaginator([1], 30, 1))->links();
        $this->assertStringContainsString('Siguiente', $html);
        $this->assertStringContainsString('resultados', $html);
        $this->assertStringNotContainsString('Showing', $html);
    }

    public function test_spanish_has_every_message_that_laravel_has(): void
    {
        foreach (['validation', 'auth', 'passwords', 'pagination'] as $file) {
            $english = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/'.$file.'.php');
            unset($english['custom'], $english['attributes']);
            $this->assertSame([], array_diff_key(Arr::dot($english), Arr::dot(require lang_path('es/'.$file.'.php'))), $file);
        }
    }

    /** Las vistas muestran d/m/Y; Y-m-d solo va en value, data-order, enlaces y variables de formulario. */
    public function test_views_show_dates_in_one_format(): void
    {
        $wrong = [];
        foreach (File::allFiles(resource_path('views')) as $file) {
            foreach (file($file->getPathname()) as $number => $line) {
                $visible = preg_replace(['/(value|data-order|href)="[^"]*"/', '/route\(.*?\]\)/', '/@php\(.*|old\(.*/'], '', $line);
                if (preg_match('/>[^<]*\{\{[^}]*format\(\'(Y-m-d|d\/m H|d \/ m)/', $visible)) {
                    $wrong[] = $file->getRelativePathname().':'.($number + 1);
                }
            }
        }

        $this->assertSame([], $wrong);
    }
}
