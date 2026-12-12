<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_material_exits', function (Blueprint $table) {
            $table->string('received_by', 180)->nullable();
            $table->string('receiver_signature_path')->nullable();
            $table->dateTime('receiver_signed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_material_exits', function (Blueprint $table) {
            $table->dropColumn(['received_by', 'receiver_signature_path', 'receiver_signed_at']);
        });
    }
};
