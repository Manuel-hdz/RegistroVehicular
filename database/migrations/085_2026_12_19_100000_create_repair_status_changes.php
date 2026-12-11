<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Historial de estados de la orden de trabajo: de ahí sale cuánto tiempo estuvo esperando refacción. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_id')->constrained('repairs')->cascadeOnDelete();
            $table->string('status', 20);
            $table->dateTime('changed_at');
            $table->string('notes', 300)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['repair_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_status_changes');
    }
};
