<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Documento de justificación (Word o PDF) que acompaña al formato en el correo de autorización. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_authorizations', fn (Blueprint $table) => $table->string('justification_path')->nullable()->after('document_path'));
    }

    public function down(): void
    {
        Schema::table('project_authorizations', fn (Blueprint $table) => $table->dropColumn('justification_path'));
    }
};
