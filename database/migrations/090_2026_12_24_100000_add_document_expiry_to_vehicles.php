<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Vencimiento de la póliza de seguro y de la verificación vehicular. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->date('insurance_expires_at')->nullable()->after('insurance_policy_path');
            $table->date('verification_expires_at')->nullable()->after('insurance_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['insurance_expires_at', 'verification_expires_at']);
        });
    }
};
