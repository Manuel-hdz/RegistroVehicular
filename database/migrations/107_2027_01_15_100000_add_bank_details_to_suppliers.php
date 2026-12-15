<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Datos bancarios del proveedor: con BBVA se paga a número de cuenta; con otro banco, a CLABE. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('bank', 60)->nullable();
            $table->string('account_number', 20)->nullable();
            $table->string('clabe', 18)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn(['bank', 'account_number', 'clabe']);
        });
    }
};
