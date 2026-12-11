<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Clasificación de fallas como en Maximo: problema → causa → solución. Trae un catálogo inicial que Mantenimiento ajusta. */
return new class extends Migration
{
    private const STARTER = [
        'problema' => ['NO ARRANCA', 'SOBRECALENTAMIENTO', 'PÉRDIDA DE POTENCIA', 'FUGA DE ACEITE', 'FUGA HIDRÁULICA', 'FUGA DE AIRE', 'FALLA ELÉCTRICA',
            'FALLA DE FRENOS', 'FALLA DE TRANSMISIÓN', 'FALLA DE DIRECCIÓN', 'FALLA DE SUSPENSIÓN', 'RUIDO O VIBRACIÓN ANORMAL', 'LLANTA DAÑADA',
            'DAÑO ESTRUCTURAL', 'FALLA DE BOMBA DE CONCRETO', 'OTRO'],
        'causa' => ['DESGASTE NORMAL', 'FALTA DE MANTENIMIENTO', 'MALA OPERACIÓN', 'LUBRICACIÓN DEFICIENTE', 'CONTAMINACIÓN (POLVO O AGUA)',
            'REFACCIÓN DEFECTUOSA', 'REPARACIÓN ANTERIOR DEFICIENTE', 'GOLPE O ACCIDENTE', 'FATIGA DE MATERIAL', 'SOBRECARGA', 'CONDICIONES DEL CAMINO', 'OTRO'],
        'solucion' => ['REEMPLAZO DE COMPONENTE', 'REPARACIÓN DE COMPONENTE', 'AJUSTE O CALIBRACIÓN', 'APRIETE', 'LIMPIEZA', 'LUBRICACIÓN', 'SOLDADURA',
            'RECONSTRUCCIÓN', 'SERVICIO EXTERNO', 'OTRO'],
    ];

    public function up(): void
    {
        Schema::create('failure_codes', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10);
            $table->string('name', 80);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['kind', 'name']);
        });
        Schema::table('repairs', function (Blueprint $table) {
            $table->foreignId('failure_problem_id')->nullable()->constrained('failure_codes')->nullOnDelete();
            $table->foreignId('failure_cause_id')->nullable()->constrained('failure_codes')->nullOnDelete();
            $table->foreignId('failure_remedy_id')->nullable()->constrained('failure_codes')->nullOnDelete();
        });

        $now = now();
        foreach (self::STARTER as $kind => $names) {
            DB::table('failure_codes')->insert(array_map(fn ($name) => ['kind' => $kind, 'name' => $name, 'active' => true, 'created_at' => $now, 'updated_at' => $now], $names));
        }
    }

    public function down(): void
    {
        Schema::table('repairs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('failure_problem_id');
            $table->dropConstrainedForeignId('failure_cause_id');
            $table->dropConstrainedForeignId('failure_remedy_id');
        });
        Schema::dropIfExists('failure_codes');
    }
};
