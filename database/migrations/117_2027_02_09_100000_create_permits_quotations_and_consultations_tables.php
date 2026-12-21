<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Permisos de trabajo (Seguridad), cotizaciones comparativas (Compras), consultas y medicamentos (Clínica). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_permits', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->string('status', 12)->default('borrador')->index();
            $table->json('types');
            $table->string('place', 120);
            $table->string('description', 1000);
            $table->string('supervisor', 120);
            $table->string('contractor', 120)->nullable();
            $table->json('workers');
            // Copia de los puntos revisados: si después cambia la lista, el permiso conserva la suya.
            $table->json('checklist');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->index();
            $table->string('notes', 1000)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('authorized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('authorized_at')->nullable();
            $table->string('signature_path')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->string('closing_notes', 1000)->nullable();
            $table->string('closing_photo_path')->nullable();
            $table->timestamps();
        });

        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requisition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained();
            $table->date('quoted_on');
            $table->date('valid_until')->nullable();
            $table->string('currency', 3)->default('MXN');
            $table->decimal('exchange_rate', 10, 4)->default(1);
            $table->unsignedSmallInteger('delivery_days')->nullable();
            $table->string('payment_terms', 150)->nullable();
            $table->string('notes', 500)->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['requisition_id', 'supplier_id']);
        });
        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requisition_item_id')->constrained()->cascadeOnDelete();
            $table->decimal('unit_price', 14, 4);
            $table->unique(['quotation_id', 'requisition_item_id']);
        });
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->foreignId('quotation_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('medical_consultations', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->dateTime('consulted_at')->index();
            $table->string('kind', 15)->index();
            $table->foreignId('personnel_id')->nullable()->constrained('personnels')->nullOnDelete();
            $table->string('full_name', 120)->index();
            $table->string('employee_number', 20)->nullable();
            $table->string('company', 120)->nullable();
            $table->string('disposition', 15);
            $table->string('attended_by', 120);
            $table->longText('data'); // cifrado
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('kind', 15);
            $table->string('unit', 30);
            $table->unsignedInteger('min_stock')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->string('lot', 60)->nullable();
            $table->date('expires_on')->nullable()->index();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();
        });
        Schema::create('medicine_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medicine_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medical_consultation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10);
            $table->integer('quantity'); // negativa en salidas
            $table->string('note', 250)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['medicine_movements', 'medicine_batches', 'medicines', 'medical_consultations'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('purchase_orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('quotation_id'));
        foreach (['quotation_items', 'quotations', 'work_permits'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
