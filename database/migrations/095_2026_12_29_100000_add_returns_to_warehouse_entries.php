<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_entries', function (Blueprint $table) {
            $table->string('notes', 500)->nullable();
        });
        Schema::table('warehouse_entry_materials', function (Blueprint $table) {
            $table->foreignId('returned_exit_id')->nullable()->constrained('warehouse_material_exits')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_entry_materials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('returned_exit_id');
        });
        Schema::table('warehouse_entries', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
