<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Histórico de solo consulta: estimaciones quincenales de Topografía en SISAD (2012-2014). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topography_estimates', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_id', 20)->unique();
            $table->date('estimated_on')->index();
            $table->string('fortnight', 30)->nullable();
            $table->string('work', 80)->index();
            $table->string('work_type', 40)->nullable();
            $table->string('category', 20)->nullable();
            $table->string('section', 20)->nullable();
            $table->string('unit', 10)->nullable();
            $table->decimal('quantity', 10, 2);
            $table->decimal('exchange_rate', 8, 4)->nullable();
            $table->decimal('total_mn', 14, 2)->default(0);
            $table->decimal('total_usd', 14, 2)->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topography_estimates');
    }
};
