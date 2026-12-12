<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Quién corrige la anomalía y para cuándo, igual que en las acciones de accidentes. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('safety_findings', function (Blueprint $table) {
            $table->string('responsible', 120)->nullable()->after('finding');
            $table->date('due_on')->nullable()->after('responsible');
        });
    }

    public function down(): void
    {
        Schema::table('safety_findings', fn (Blueprint $table) => $table->dropColumn(['responsible', 'due_on']));
    }
};
