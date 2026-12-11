<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Foto opcional del checklist diario (se guarda en storage/app/private, no en public). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_checklists', function (Blueprint $table) {
            $table->string('photo_path', 255)->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('equipment_checklists', function (Blueprint $table) {
            $table->dropColumn('photo_path');
        });
    }
};
