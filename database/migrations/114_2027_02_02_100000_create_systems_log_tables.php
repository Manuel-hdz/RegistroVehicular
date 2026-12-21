<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Registro de Sistemas (antes Dashboard_Sistemas_Final.xlsx): servicios, fallas de detectores y avance de documentación. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('it_services', function (Blueprint $table) {
            $table->id();
            $table->date('reported_on')->index();
            $table->string('cost_center', 40);
            $table->string('category', 40);
            $table->string('type', 60)->nullable();
            $table->string('asset', 120)->nullable();
            $table->string('request', 255);
            $table->string('modality', 20);
            $table->text('action')->nullable();
            $table->string('status', 20);
            $table->date('closed_on')->nullable();
            $table->string('responsible', 120)->nullable();
            $table->text('evidence')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('detector_failures', function (Blueprint $table) {
            $table->id();
            $table->date('failed_on')->index();
            $table->string('serial', 40);
            $table->string('failure', 40);
            $table->string('repair', 255)->nullable();
            $table->string('status', 20);
            $table->date('closed_on')->nullable();
            $table->string('cost_center', 40);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['serial', 'failure']);
        });

        Schema::create('process_documentations', function (Blueprint $table) {
            $table->id();
            $table->string('department', 60)->unique();
            $table->unsignedSmallInteger('documented')->default(0);
            $table->unsignedSmallInteger('total')->default(10);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('process_documentations');
        Schema::dropIfExists('detector_failures');
        Schema::dropIfExists('it_services');
    }
};
