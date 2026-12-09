<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Historial clínico (examen médico). Solo lo necesario para buscar queda sin cifrar; lo médico va cifrado en "data".
        Schema::create('medical_exams', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->string('exam_type', 20); // ingreso | periodico | externo
            $table->foreignId('personnel_id')->nullable()->constrained('personnels')->nullOnDelete();
            $table->string('employee_number', 20)->nullable();
            $table->string('full_name', 120);
            $table->string('company', 120)->nullable();
            $table->string('position', 120)->nullable();
            $table->date('examined_on');
            $table->string('doctor', 120)->nullable();
            $table->date('next_exam_on')->nullable();
            $table->string('legacy_source', 20)->nullable(); // 'sisad' mientras no se edite aquí
            $table->longText('data')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index('full_name');
            $table->index('examined_on');
            $table->index('next_exam_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_exams');
    }
};
