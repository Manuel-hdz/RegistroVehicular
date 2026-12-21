<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Compromisos de la reunión diaria (Concentrado_compromisos.xlsx), sus avances y las minutas. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commitments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->unsignedInteger('number')->index();
            $table->string('department', 60)->index();
            $table->string('unit', 150);
            $table->string('status', 10)->index();
            // Semáforo de la última carga del Excel: si difiere de status, alguien lo cambió en el sistema.
            $table->string('sheet_status', 10);
            $table->string('title', 500);
            $table->string('responsible', 500)->nullable();
            $table->text('due_text')->nullable();
            $table->mediumText('description')->nullable();
            $table->text('week_notes')->nullable();
            $table->text('evidence')->nullable();
            $table->text('previous_due')->nullable();
            $table->date('due_on')->nullable()->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('opened_on')->nullable();
            $table->date('closed_on')->nullable();
            $table->timestamps();
        });

        Schema::create('commitment_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commitment_id')->constrained('commitments')->cascadeOnDelete();
            $table->text('note');
            $table->string('status', 10);
            // Ya está escrita en el Excel: no se vuelve a agregar al descargarlo.
            $table->boolean('in_sheet')->default(false);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('commitment_minutes', function (Blueprint $table) {
            $table->id();
            $table->date('meeting_on')->unique();
            $table->string('title', 255);
            $table->mediumText('lines');
            $table->text('codes');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commitment_minutes');
        Schema::dropIfExists('commitment_notes');
        Schema::dropIfExists('commitments');
    }
};
