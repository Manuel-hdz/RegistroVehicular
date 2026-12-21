<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Avances de los reportes de Sistemas; cada nota es de un servicio o de una falla de detector. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('systems_progress_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('it_service_id')->nullable()->constrained('it_services')->cascadeOnDelete();
            $table->foreignId('detector_failure_id')->nullable()->constrained('detector_failures')->cascadeOnDelete();
            $table->date('noted_on');
            $table->text('note');
            $table->string('status', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('systems_progress_notes');
    }
};
