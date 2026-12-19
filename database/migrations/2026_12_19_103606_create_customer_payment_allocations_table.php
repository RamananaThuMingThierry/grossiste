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
        if (! Schema::hasTable('customer_payment_allocations')) {
            Schema::create('customer_payment_allocations', function (Blueprint $table) {
                $table->id();

                $table->foreignId('customer_payment_id')
                    ->constrained('customer_payments')
                    ->restrictOnDelete();

                $table->foreignId('customer_invoice_id')
                    ->constrained('customer_invoices')
                    ->restrictOnDelete();

                $table->decimal('amount', 18, 2);

                $table->timestamp('allocated_at');

                $table->foreignId('allocated_by')
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->timestamps();
            });
        }

        if (! Schema::hasIndex('customer_payment_allocations', 'cust_pay_alloc_payment_invoice_unique')) {
            Schema::table('customer_payment_allocations', function (Blueprint $table) {
                $table->unique(
                    ['customer_payment_id', 'customer_invoice_id'],
                    'cust_pay_alloc_payment_invoice_unique'
                );
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_payment_allocations');
    }
};
