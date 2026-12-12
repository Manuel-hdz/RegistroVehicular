<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_custodies', function (Blueprint $table) {
            $table->string('position', 120)->nullable()->after('responsible');
            $table->string('department', 120)->nullable()->after('position');
            $table->string('employee_number', 40)->nullable()->after('department');
            $table->string('physical_condition', 40)->nullable()->after('accessories');
            $table->text('observations')->nullable()->after('physical_condition');
            $table->string('sign_token', 64)->nullable()->unique();
            $table->string('systems_signature_path')->nullable();
            $table->string('signature_path')->nullable();
            $table->dateTime('signed_at')->nullable();
            $table->string('signed_ip', 45)->nullable();
            $table->string('signed_document_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('equipment_custodies', function (Blueprint $table) {
            $table->dropUnique(['sign_token']);
            $table->dropColumn(['position', 'department', 'employee_number', 'physical_condition', 'observations', 'sign_token', 'systems_signature_path', 'signature_path', 'signed_at', 'signed_ip', 'signed_document_path']);
        });
    }
};
