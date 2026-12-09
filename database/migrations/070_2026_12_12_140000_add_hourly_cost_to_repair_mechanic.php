<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Costo por hora del mecánico el día de la reparación: un aumento de sueldo no cambia reparaciones pasadas.
        Schema::table('repair_mechanic', function (Blueprint $table) {
            $table->decimal('hourly_cost', 10, 2)->nullable()->after('hours');
        });
    }

    public function down(): void
    {
        Schema::table('repair_mechanic', fn (Blueprint $table) => $table->dropColumn('hourly_cost'));
    }
};
