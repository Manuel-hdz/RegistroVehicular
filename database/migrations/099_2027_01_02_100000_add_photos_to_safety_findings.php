<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Evidencia: foto de la anomalía y foto de cómo quedó corregida. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('safety_findings', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('finding');
            $table->string('correction_photo_path')->nullable()->after('correction');
        });
    }

    public function down(): void
    {
        Schema::table('safety_findings', fn (Blueprint $table) => $table->dropColumn(['photo_path', 'correction_photo_path']));
    }
};
