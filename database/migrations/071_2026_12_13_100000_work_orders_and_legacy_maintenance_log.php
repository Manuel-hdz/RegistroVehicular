<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reparaciones pasa a ser orden de trabajo interna (folio, tipo, estado, actividades) y se agrega el historial
 * de mantenimiento de SISAD (bitacora_mtto 2012-2021), de solo consulta, por equipo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repairs', function (Blueprint $table) {
            $table->string('folio', 20)->nullable()->unique()->after('id');
            $table->string('type', 20)->default('correctivo')->after('vehicle_id');
            $table->string('status', 20)->default('abierta')->after('type');
            $table->foreignId('maintenance_plan_id')->nullable()->after('status')->constrained('maintenance_plans')->nullOnDelete();
            $table->string('shift', 30)->nullable()->after('started_at');
            $table->decimal('meter_reading', 12, 1)->nullable()->after('shift');
            $table->string('reported_by', 120)->nullable()->after('meter_reading');
            $table->string('reported_issue', 1000)->nullable()->after('reported_by');
            $table->dateTime('finished_at')->nullable()->after('duration_hours');
            $table->foreignId('user_id')->nullable()->after('notes')->constrained('users')->nullOnDelete();
        });
        // Las reparaciones ya capturadas eran trabajos terminados.
        DB::table('repairs')->update(['status' => 'cerrada']);

        Schema::create('repair_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repair_id')->constrained('repairs')->cascadeOnDelete();
            $table->string('system', 120)->nullable();
            $table->string('application', 120)->nullable();
            $table->string('description', 1000);
            $table->timestamps();
        });

        Schema::create('legacy_maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_id', 20)->unique();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->string('equipment_code', 20);
            $table->string('type', 20)->nullable();
            $table->date('done_on')->nullable();
            $table->string('shift', 30)->nullable();
            $table->decimal('meter_reading', 12, 1)->nullable();
            $table->string('duration', 10)->nullable();
            $table->decimal('cost', 12, 2)->nullable();
            $table->string('invoice', 20)->nullable();
            $table->string('work_order', 20)->nullable();
            $table->string('mechanics', 500)->nullable();
            $table->json('activities')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->index(['vehicle_id', 'done_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legacy_maintenance_logs');
        Schema::dropIfExists('repair_activities');
        Schema::table('repairs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('maintenance_plan_id');
            $table->dropConstrainedForeignId('user_id');
            $table->dropUnique(['folio']);
            $table->dropColumn(['folio', 'type', 'status', 'shift', 'meter_reading', 'reported_by', 'reported_issue', 'finished_at']);
        });
    }
};
