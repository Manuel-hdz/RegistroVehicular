<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Hora real en que se capturó la salida y la entrada, para marcar las que se llenaron después. */
    public function up(): void
    {
        Schema::table('movements', function (Blueprint $table) {
            $table->timestamp('out_recorded_at')->nullable();
            $table->timestamp('in_recorded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('movements', function (Blueprint $table) {
            $table->dropColumn(['out_recorded_at', 'in_recorded_at']);
        });
    }
};
