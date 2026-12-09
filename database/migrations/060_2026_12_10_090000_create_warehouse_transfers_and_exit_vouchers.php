<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->foreignId('origin_cost_center_id')->constrained('cost_centers');
            $table->foreignId('destination_cost_center_id')->constrained('cost_centers');
            $table->string('status', 20)->default('in_transit');
            $table->dateTime('sent_at');
            $table->string('carried_by', 180)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('sent_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('received_at')->nullable();
            $table->foreignId('received_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('receipt_notes')->nullable();
            $table->foreignId('warehouse_entry_id')->nullable()->constrained('warehouse_entries')->nullOnDelete();
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
            $table->index(['origin_cost_center_id', 'status']);
            $table->index(['destination_cost_center_id', 'status']);
        });

        Schema::create('warehouse_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_transfer_id')->constrained('warehouse_transfers')->cascadeOnDelete();
            $table->foreignId('part_id')->constrained('parts');
            $table->decimal('quantity_sent', 12, 2);
            $table->decimal('quantity_received', 12, 2)->nullable();
            $table->foreignId('warehouse_location_id')->nullable()->constrained('warehouse_locations')->nullOnDelete();
            $table->timestamps();
        });

        // Un vale de salida agrupa varias partidas (una fila por material) con el mismo folio.
        Schema::table('warehouse_material_exits', function (Blueprint $table) {
            $table->string('exit_folio', 20)->nullable()->index();
            $table->string('department', 60)->nullable();
            $table->string('shift', 20)->nullable();
            $table->string('account', 80)->nullable();
            $table->string('subaccount', 80)->nullable();
            $table->string('equipment', 60)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('warehouse_transfer_id')->nullable()->constrained('warehouse_transfers')->nullOnDelete();
        });

        Schema::table('warehouse_entries', function (Blueprint $table) {
            $table->foreignId('warehouse_transfer_id')->nullable()->constrained('warehouse_transfers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('warehouse_transfer_id');
        });
        Schema::table('warehouse_material_exits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('warehouse_transfer_id');
            $table->dropIndex(['exit_folio']);
            $table->dropColumn(['exit_folio', 'department', 'shift', 'account', 'subaccount', 'equipment', 'notes']);
        });
        Schema::dropIfExists('warehouse_transfer_items');
        Schema::dropIfExists('warehouse_transfers');
    }
};
