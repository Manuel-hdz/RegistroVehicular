<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Quién captura la pre-nómina de cada unidad y a qué correo se le avisa. Se publica antes que el código que la usa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_presheet_designees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_unit_id')->constrained('hr_units')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('email')->nullable();
            $table->string('last_notice', 20)->nullable(); // semana y tipo del último correo, para no repetirlo
            $table->timestamps();
            $table->unique(['hr_unit_id', 'user_id']);
        });

        // Quien ya capturaba por estar marcado en Reclutamiento › Unidades conserva su acceso.
        foreach (DB::table('hr_unit_user')->join('users', 'users.id', '=', 'hr_unit_user.user_id')->get(['hr_unit_id', 'user_id', 'module_actions']) as $row) {
            if (in_array('capturar', json_decode((string) $row->module_actions, true)['prenomina'] ?? [], true)) {
                DB::table('payroll_presheet_designees')->insert(['hr_unit_id' => $row->hr_unit_id, 'user_id' => $row->user_id, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_presheet_designees');
    }
};
