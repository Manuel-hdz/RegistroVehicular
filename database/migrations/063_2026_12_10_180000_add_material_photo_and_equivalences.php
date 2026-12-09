<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->string('photo_path')->nullable();
            $table->string('application', 150)->nullable();
        });

        // Otras claves o números de parte del mismo material (por proveedor o fabricante).
        Schema::create('part_equivalences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained('parts')->cascadeOnDelete();
            $table->string('code', 60);
            $table->string('description', 150)->nullable();
            $table->string('supplier', 120)->nullable();
            $table->timestamps();
            $table->unique(['part_id', 'code']);
            $table->index('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_equivalences');
        Schema::table('parts', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'application']);
        });
    }
};
