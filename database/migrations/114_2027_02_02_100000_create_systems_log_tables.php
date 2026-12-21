<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Registro de Sistemas (antes Dashboard_Sistemas_Final.xlsx): servicios, fallas de detectores y proyectos. */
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

        // Proyectos con avance por conceptos; la documentación de procesos del Excel es uno de ellos.
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->text('description')->nullable();
            $table->string('responsible', 120)->nullable();
            $table->string('unit', 30)->nullable();
            $table->string('status', 20);
            $table->date('due_on')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('project_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedSmallInteger('done')->default(0);
            $table->unsignedSmallInteger('total');
            $table->timestamps();
            $table->unique(['project_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_items');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('detector_failures');
        Schema::dropIfExists('it_services');
    }
};
