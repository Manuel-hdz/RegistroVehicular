<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_entries', function (Blueprint $table) {
            $table->foreignId('purchase_order_id')->nullable()->after('cost_center_id')->constrained('purchase_orders')->nullOnDelete();
            $table->string('invoice_number', 40)->nullable()->after('invoice_path');
        });

        Schema::table('warehouse_entry_materials', function (Blueprint $table) {
            $table->foreignId('purchase_order_item_id')->nullable()->after('part_id')->constrained('purchase_order_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_entry_materials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_order_item_id');
        });

        Schema::table('warehouse_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_order_id');
            $table->dropColumn('invoice_number');
        });
    }
};
