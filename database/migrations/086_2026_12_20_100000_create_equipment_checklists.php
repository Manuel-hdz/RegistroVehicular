<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Checklist diario del operador: los puntos a revisar y cada revisión con su resultado. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checklist_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('family', 150)->nullable(); // null = todos los equipos
            $table->boolean('critical')->default(false); // una falla deja el equipo no disponible
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('equipment_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('operator_name', 150);
            $table->dateTime('checked_at');
            $table->decimal('meter_reading', 10, 1)->nullable();
            $table->unsignedSmallInteger('failures')->default(0);
            $table->boolean('critical_failure')->default(false);
            $table->string('notes', 1000)->nullable();
            $table->foreignId('repair_id')->nullable()->constrained('repairs')->nullOnDelete();
            $table->timestamps();
            $table->index(['checked_at', 'vehicle_id']);
        });

        Schema::create('equipment_checklist_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_checklist_id')->constrained('equipment_checklists')->cascadeOnDelete();
            $table->foreignId('checklist_item_id')->nullable()->constrained('checklist_items')->nullOnDelete();
            $table->string('item_name', 150);
            $table->boolean('critical')->default(false);
            $table->boolean('ok');
            $table->string('comment', 300)->nullable();
            $table->timestamps();
        });

        $now = now();
        $items = [
            ['Nivel de aceite de motor', true], ['Nivel de refrigerante', true], ['Nivel de aceite hidráulico', true],
            ['Frenos de servicio y estacionamiento', true], ['Dirección', true], ['Cinturón de seguridad', true],
            ['Sin fugas visibles (aceite, combustible, hidráulico)', false], ['Llantas: presión y estado', false],
            ['Luces y torreta', false], ['Alarma de reversa y claxon', false], ['Tablero sin testigos de falla', false],
            ['Extintor cargado', false], ['Espejos y cristales', false], ['Nivel de combustible', false],
        ];
        DB::table('checklist_items')->insert(collect($items)->map(fn ($item, $i) => [
            'name' => $item[0], 'critical' => $item[1], 'position' => $i + 1, 'active' => true, 'created_at' => $now, 'updated_at' => $now,
        ])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_checklist_answers');
        Schema::dropIfExists('equipment_checklists');
        Schema::dropIfExists('checklist_items');
    }
};
