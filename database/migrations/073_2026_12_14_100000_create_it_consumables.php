<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Consumibles de Sistemas (tóner, cartuchos, cintas) con existencia y entregas por departamento (antes bd_sistemas de SISAD). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('it_consumables', function (Blueprint $table) {
            $table->id();
            $table->string('description', 60);
            $table->string('type', 30)->nullable();
            $table->string('color', 20)->nullable();
            $table->string('printer', 60)->nullable();
            $table->integer('stock')->default(0);
            $table->string('legacy_id', 12)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('it_consumable_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('it_consumable_id')->constrained('it_consumables')->cascadeOnDelete();
            $table->string('direction', 7);
            $table->date('moved_on');
            $table->string('department', 40)->nullable();
            $table->string('employee', 120)->nullable();
            $table->integer('quantity');
            $table->string('legacy_id', 13)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['moved_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('it_consumable_movements');
        Schema::dropIfExists('it_consumables');
    }
};
