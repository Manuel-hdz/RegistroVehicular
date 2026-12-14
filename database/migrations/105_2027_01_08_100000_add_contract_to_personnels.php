<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tipo de contrato y fecha de vencimiento para avisar contratos por vencer. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personnels', function (Blueprint $table) {
            $table->string('contract_type', 40)->nullable();
            $table->date('contract_ends_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('personnels', function (Blueprint $table) {
            $table->dropColumn(['contract_type', 'contract_ends_on']);
        });
    }
};
