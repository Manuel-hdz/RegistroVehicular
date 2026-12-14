<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fecha de inducción y documentos del expediente que no aplican al colaborador. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personnels', function (Blueprint $table) {
            $table->date('induction_date')->nullable();
            $table->json('documents_not_applicable')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('personnels', function (Blueprint $table) {
            $table->dropColumn(['induction_date', 'documents_not_applicable']);
        });
    }
};
