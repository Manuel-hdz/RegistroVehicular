<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Formato de autorización (Word) que da origen a un proyecto y su firma por correo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_authorizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->json('fields');
            $table->string('document_path');
            $table->string('approver_email', 190);
            $table->string('sign_token', 64)->unique();
            $table->timestamp('sent_at')->nullable();
            $table->string('decision', 30)->nullable();
            $table->text('observations')->nullable();
            $table->string('signer_name', 120)->nullable();
            $table->string('signature_path')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->string('signed_ip', 45)->nullable();
            $table->string('signed_document_path')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_authorizations');
    }
};
