<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Requisiciones unificadas para todos los departamentos (antes una tabla por base en SISAD):
 * folio por departamento, prioridad, autorización del administrador del módulo,
 * estado por partida y datos de origen para lo importado de SISAD.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requisitions', function (Blueprint $table) {
            $table->string('folio', 20)->nullable()->after('id');
            $table->string('department', 60)->nullable()->after('folio');
            $table->foreignId('requested_by_user_id')->nullable()->after('requester_name')->constrained('users')->nullOnDelete();
            $table->string('prepared_by_name', 150)->nullable()->after('requested_by_user_id');
            $table->date('requested_on')->nullable()->after('prepared_by_name');
            $table->string('priority', 10)->default('media')->after('requested_on');
            $table->text('justification')->nullable()->after('priority');
            $table->text('observations')->nullable()->after('justification');
            $table->foreignId('authorized_by_user_id')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('authorized_at')->nullable()->after('authorized_by_user_id');
            $table->string('authorization_comment', 255)->nullable()->after('authorized_at');
            $table->text('purchasing_comment')->nullable()->after('authorization_comment');
            $table->string('legacy_source', 30)->nullable();
            $table->string('legacy_database', 40)->nullable();
            $table->string('legacy_folio', 20)->nullable();
            $table->unique('folio');
            $table->unique(['legacy_source', 'legacy_database', 'legacy_folio'], 'requisitions_legacy_unique');
            $table->index(['department', 'status']);
        });

        Schema::table('requisition_items', function (Blueprint $table) {
            $table->unsignedInteger('line_number')->nullable()->after('requisition_id');
            $table->string('unit', 20)->nullable()->after('quantity');
            $table->string('application', 150)->nullable()->after('unit');
            $table->string('status', 20)->default('pending')->after('justification');
            $table->date('status_changed_on')->nullable()->after('status');
            $table->decimal('unit_price', 14, 4)->nullable()->after('status_changed_on');
            $table->string('currency', 10)->nullable()->after('unit_price');
            $table->decimal('delivered_quantity', 12, 2)->default(0)->after('currency');
            $table->string('comments', 255)->nullable()->after('delivered_quantity');
            $table->string('legacy_material_code', 30)->nullable();
            $table->string('legacy_equipment', 30)->nullable();
            $table->string('legacy_cost_account', 40)->nullable();
        });

        // Folio para las requisiciones capturadas antes de este cambio (mismo formato que se mostraba).
        DB::table('requisitions')->whereNull('folio')->orderBy('id')->each(function ($requisition) {
            $date = $requisition->created_at ? date('Ymd', strtotime($requisition->created_at)) : date('Ymd');
            DB::table('requisitions')->where('id', $requisition->id)->update([
                'folio' => 'REQ-'.$date.'-'.str_pad((string) $requisition->id, 4, '0', STR_PAD_LEFT),
                'requested_on' => $requisition->created_at ? date('Y-m-d', strtotime($requisition->created_at)) : null,
            ]);
        });

        // Estado de partidas existentes a partir de sus marcas.
        DB::table('requisition_items')->where('is_in_storage', true)->update(['status' => 'delivered']);
        DB::table('requisition_items')->where('is_in_storage', false)->where('is_ordered', true)->update(['status' => 'ordered']);
    }

    public function down(): void
    {
        Schema::table('requisition_items', function (Blueprint $table) {
            $table->dropColumn([
                'line_number', 'unit', 'application', 'status', 'status_changed_on', 'unit_price', 'currency',
                'delivered_quantity', 'comments', 'legacy_material_code', 'legacy_equipment', 'legacy_cost_account',
            ]);
        });

        Schema::table('requisitions', function (Blueprint $table) {
            $table->dropUnique('requisitions_legacy_unique');
            $table->dropUnique(['folio']);
            $table->dropIndex(['department', 'status']);
            $table->dropConstrainedForeignId('requested_by_user_id');
            $table->dropConstrainedForeignId('authorized_by_user_id');
            $table->dropColumn([
                'folio', 'department', 'prepared_by_name', 'requested_on', 'priority', 'justification', 'observations',
                'authorized_at', 'authorization_comment', 'purchasing_comment', 'legacy_source', 'legacy_database', 'legacy_folio',
            ]);
        });
    }
};
