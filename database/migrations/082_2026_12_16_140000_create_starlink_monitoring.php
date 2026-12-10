<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('starlink_terminals', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('site', 120)->nullable();
            $table->string('token_hash', 64)->unique();
            $table->string('dish_id', 80)->nullable();
            $table->string('software_version', 120)->nullable();
            $table->dateTime('last_report_at')->nullable();
            $table->string('state', 60)->nullable();
            $table->decimal('latency_ms', 8, 1)->nullable();
            $table->decimal('drop_rate', 6, 4)->nullable();
            $table->decimal('obstruction', 6, 4)->nullable();
            $table->unsignedBigInteger('downlink_bps')->nullable();
            $table->unsignedBigInteger('uplink_bps')->nullable();
            $table->unsignedBigInteger('uptime_s')->nullable();
            $table->json('alerts')->nullable();
            $table->timestamps();
        });

        Schema::create('starlink_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('starlink_terminal_id')->constrained()->cascadeOnDelete();
            $table->dateTime('reported_at')->index();
            $table->string('state', 60)->nullable();
            $table->decimal('latency_ms', 8, 1)->nullable();
            $table->decimal('drop_rate', 6, 4)->nullable();
            $table->decimal('obstruction', 6, 4)->nullable();
            $table->unsignedBigInteger('downlink_bps')->nullable();
            $table->unsignedBigInteger('uplink_bps')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('starlink_readings');
        Schema::dropIfExists('starlink_terminals');
    }
};
