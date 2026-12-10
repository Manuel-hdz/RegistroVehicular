<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Producción: bitácora diaria de m³ por destino, presupuesto por periodo y colados a clientes (antes bd_produccion de SISAD). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_logs', function (Blueprint $table) {
            $table->id();
            $table->date('produced_on');
            $table->string('destination', 60);
            $table->decimal('volume', 10, 2);
            $table->string('notes', 200)->nullable();
            $table->string('legacy_id', 40)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['produced_on', 'destination']);
        });

        Schema::create('production_budgets', function (Blueprint $table) {
            $table->id();
            $table->string('destination', 60);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->decimal('volume', 10, 2);
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->index(['starts_on', 'ends_on']);
        });

        Schema::create('concrete_pours', function (Blueprint $table) {
            $table->id();
            $table->date('poured_on');
            $table->string('client', 120);
            $table->string('location', 150)->nullable();
            $table->string('mix', 60)->nullable();
            $table->string('pour_type', 20);
            $table->decimal('volume', 8, 2);
            $table->string('delivery_notes', 60)->nullable();
            $table->boolean('with_invoice')->default(false);
            $table->boolean('paid')->default(false);
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('notes', 200)->nullable();
            $table->string('legacy_id', 40)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('poured_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concrete_pours');
        Schema::dropIfExists('production_budgets');
        Schema::dropIfExists('production_logs');
    }
};
