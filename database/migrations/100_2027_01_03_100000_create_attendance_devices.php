<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dispositivos autorizados para el checador web y de qué dispositivo vino cada checada. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('device_hash', 64)->nullable()->unique(); // sha256 de la clave guardada en la cookie del dispositivo
            $table->string('activation_hash', 64)->nullable()->unique(); // sha256 del enlace de activación (un solo uso)
            $table->dateTime('activation_expires_at')->nullable();
            $table->dateTime('activated_at')->nullable();
            $table->dateTime('last_seen_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('attendance_punches', function (Blueprint $table) {
            $table->foreignId('attendance_device_id')->nullable()->constrained('attendance_devices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendance_punches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('attendance_device_id');
        });
        Schema::dropIfExists('attendance_devices');
    }
};
