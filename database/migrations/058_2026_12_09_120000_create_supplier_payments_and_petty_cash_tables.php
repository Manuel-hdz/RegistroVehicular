<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->decimal('paid_amount', 14, 2)->default(0)->after('total');
        });

        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->date('paid_on');
            $table->string('payment_method', 40);
            $table->string('reference', 80)->nullable();
            $table->string('invoice_number', 120)->nullable();
            $table->string('currency', 10)->default('MXN');
            $table->decimal('amount', 14, 2);
            $table->text('comments')->nullable();
            $table->string('status', 20)->default('applied');
            $table->string('cancellation_reason', 255)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['supplier_id', 'paid_on']);
        });

        Schema::create('supplier_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_payment_id')->constrained('supplier_payments')->cascadeOnDelete();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders');
            $table->decimal('amount', 14, 2);
            $table->timestamps();
        });

        Schema::create('petty_cash_funds', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120)->nullable();
            $table->decimal('budget', 14, 2)->nullable();
            $table->date('opened_on');
            $table->date('closed_on')->nullable();
            $table->string('status', 20)->default('open');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('legacy_source', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('petty_cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('petty_cash_fund_id')->constrained('petty_cash_funds')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->date('given_on');
            $table->string('responsible', 120);
            $table->string('department', 60)->nullable();
            $table->string('description', 255);
            $table->decimal('amount_given', 14, 2);
            $table->decimal('amount_spent', 14, 2)->nullable();
            $table->decimal('amount_returned', 14, 2)->nullable();
            $table->string('invoice_reference', 120)->nullable();
            $table->string('status', 20)->default('open');
            $table->date('settled_on')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('settled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['petty_cash_fund_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('petty_cash_movements');
        Schema::dropIfExists('petty_cash_funds');
        Schema::dropIfExists('supplier_payment_allocations');
        Schema::dropIfExists('supplier_payments');
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('paid_amount');
        });
    }
};
