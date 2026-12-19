<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('customer_invoices', function (Blueprint $table) {
            $table->id();

            $table->string('reference', 50)->unique();

            $table->string('invoice_number', 100)->unique();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();

            $table->foreignId('sales_order_id')
                ->nullable()
                ->constrained('sales_orders')
                ->restrictOnDelete();

            $table->date('invoice_date');
            $table->date('due_date')->nullable();

            // Informations historiques du client
            $table->string('customer_name');
            $table->string('customer_nif', 50)->nullable();
            $table->string('customer_stat', 50)->nullable();
            $table->text('billing_address')->nullable();

            $table->string('currency', 3)->default('MGA');

            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->decimal('shipping_amount', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2);

            $table->string('status', 30)->default('DRAFT');

            $table->string('attachment')->nullable();

            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('validated_at')->nullable();

            $table->timestamps();

            $table->index(['customer_id', 'status']);
            $table->index('invoice_date');
            $table->index('due_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_invoices');
    }
};
