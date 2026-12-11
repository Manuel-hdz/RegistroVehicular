<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Revisión rápida de la unidad al salir y al regresar: anomalías marcadas y foto opcional. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movements', function (Blueprint $table) {
            $table->json('issues_out')->nullable();
            $table->string('photo_out_path')->nullable();
            $table->json('issues_in')->nullable();
            $table->string('photo_in_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('movements', function (Blueprint $table) {
            $table->dropColumn(['issues_out', 'photo_out_path', 'issues_in', 'photo_in_path']);
        });
    }
};
