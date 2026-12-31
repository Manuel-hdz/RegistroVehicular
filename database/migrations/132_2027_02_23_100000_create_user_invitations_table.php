<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Registro de usuarios por invitación: a quién se invitó, qué solicitó y quién lo resolvió. Se publica antes que el código que la usa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_invitations', function (Blueprint $table) {
            $table->id();
            $table->string('email', 190)->index();
            $table->string('token', 64)->unique();
            $table->string('status', 20)->default('invitada')->index(); // invitada, pendiente, aceptada, rechazada
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            // Lo que captura la persona. La contraseña va cifrada (hash) y se borra al resolver la solicitud.
            $table->string('name', 150)->nullable();
            $table->string('username', 191)->nullable();
            $table->string('password')->nullable();
            $table->string('department', 60)->nullable();
            $table->foreignId('cost_center_id')->nullable()->constrained('cost_centers')->nullOnDelete();
            $table->timestamp('registered_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            // En cascada: la invitación no debe impedir borrar una cuenta sin registros (UserController::capturedRecords).
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_invitations');
    }
};
