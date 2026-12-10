<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Despachos de combustible y lubricantes por equipo (antes bitacora_aceite y bitacora_gasolina de SISAD). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fluid_dispenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->string('equipment_code', 20)->nullable();
            $table->string('product', 60);
            $table->date('dispensed_on');
            $table->string('shift', 20)->nullable();
            $table->decimal('quantity', 10, 2);
            $table->decimal('meter_reading', 12, 1)->nullable();
            $table->decimal('unit_cost', 10, 2)->nullable();
            $table->string('voucher', 30)->nullable();
            $table->string('responsible', 120)->nullable();
            $table->string('notes', 300)->nullable();
            $table->string('legacy_id', 30)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['vehicle_id', 'dispensed_on']);
            $table->index(['dispensed_on', 'product']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fluid_dispenses');
    }
};
