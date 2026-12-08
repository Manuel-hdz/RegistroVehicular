<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('rfc', 13)->unique();
            $table->string('code', 20)->nullable();
            $table->string('business_name', 150);
            $table->string('street', 100)->nullable();
            $table->string('exterior_number', 20)->nullable();
            $table->string('interior_number', 20)->nullable();
            $table->string('neighborhood', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('state', 80)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('phone_alt', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('email_alt', 120)->nullable();
            $table->string('contact_name', 120)->nullable();
            $table->string('supplies', 255)->nullable();
            $table->boolean('is_critical')->default(false);
            $table->text('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->string('legacy_source', 30)->nullable();
            $table->timestamps();
            $table->index(['active', 'business_name']);
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->foreignId('requisition_id')->nullable()->constrained('requisitions')->nullOnDelete();
            $table->string('department', 60)->nullable();
            $table->string('requesting_area', 100)->nullable();
            $table->date('ordered_on');
            $table->string('status', 30)->default('awaiting_authorization');
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('currency', 10)->default('MXN');
            $table->decimal('tax_rate', 6, 4)->default(0.16);
            $table->decimal('discount_percent', 6, 2)->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('delivery_terms', 120)->nullable();
            $table->string('payment_terms', 150)->nullable();
            $table->string('delivery_time', 40)->nullable();
            $table->string('payment_method', 40)->nullable();
            $table->string('order_channel', 20)->nullable();
            $table->date('expected_delivery_on')->nullable();
            $table->date('paid_on')->nullable();
            $table->text('comments')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('prepared_by_name', 150)->nullable();
            $table->string('reviewed_by_name', 150)->nullable();
            $table->foreignId('authorized_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('authorized_by_name', 150)->nullable();
            $table->timestamp('authorized_at')->nullable();
            $table->string('cancellation_reason', 255)->nullable();
            $table->string('legacy_source', 30)->nullable();
            $table->string('legacy_folio', 20)->nullable();
            $table->timestamps();
            $table->unique(['legacy_source', 'legacy_folio'], 'purchase_orders_legacy_unique');
            $table->index(['status', 'ordered_on']);
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('requisition_item_id')->nullable()->constrained('requisition_items')->nullOnDelete();
            $table->unsignedInteger('line_number');
            $table->string('description', 400);
            $table->string('unit', 20)->nullable();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 14, 4)->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('received_quantity', 12, 2)->default(0);
            $table->string('status', 20)->default('pending');
            $table->string('equipment', 30)->nullable();
            $table->string('cost_account', 40)->nullable();
            $table->unsignedInteger('legacy_requisition_line')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('suppliers');
    }
};
