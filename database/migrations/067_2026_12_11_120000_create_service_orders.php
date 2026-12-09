<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_orders', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique(); // en SISAD: id_orden (SEC1226023)
            $table->string('classification', 20);
            $table->string('department', 20);
            $table->date('created_on');
            $table->date('sent_on')->nullable();
            $table->date('received_on')->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('supplier_name', 200);
            $table->string('requested_by', 120)->nullable();
            $table->string('authorized_by', 120)->nullable();
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->string('currency', 3)->default('MXN');
            $table->string('invoice', 60)->nullable();
            $table->boolean('completed')->default(false); // "complementada": ya tiene costo y factura
            $table->text('notes')->nullable();
            $table->string('legacy_source', 20)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['created_on', 'department']);
        });

        Schema::create('service_order_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('line');
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('equipment_code', 100)->nullable();
            $table->string('system', 120)->nullable();
            $table->string('application', 120)->nullable();
            $table->text('description');
            $table->decimal('cost', 14, 2)->default(0);
            $table->boolean('done')->default(false);
            $table->timestamps();
            $table->index('vehicle_id');
        });

        Schema::create('service_order_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained()->cascadeOnDelete();
            $table->string('description', 250);
            $table->decimal('quantity', 12, 2)->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_order_materials');
        Schema::dropIfExists('service_order_activities');
        Schema::dropIfExists('service_orders');
    }
};
