<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Motivo del viaje y quién autorizó la salida. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movements', function (Blueprint $table) {
            $table->string('purpose', 255)->nullable()->after('destination');
            $table->string('authorized_by', 150)->nullable()->after('purpose');
        });
    }

    public function down(): void
    {
        Schema::table('movements', function (Blueprint $table) {
            $table->dropColumn(['purpose', 'authorized_by']);
        });
    }
};
