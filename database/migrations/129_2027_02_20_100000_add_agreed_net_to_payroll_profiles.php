<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Neto pactado por periodo. Se publica antes que el código que lo usa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_profiles', function (Blueprint $table) {
            $table->decimal('agreed_net', 12, 2)->nullable()->after('payment_value');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_profiles', function (Blueprint $table) {
            $table->dropColumn('agreed_net');
        });
    }
};
