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
        Schema::create('customer_credit_notes', function (Blueprint $table) {
            $table->id();

            $table->string('reference', 50)->unique();

            $table->string('credit_note_number', 100)->unique();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();

            $table->foreignId('customer_invoice_id')
                ->nullable()
                ->constrained('customer_invoices')
                ->restrictOnDelete();

            $table->foreignId('customer_return_id')
                ->nullable()
                ->constrained('customer_returns')
                ->restrictOnDelete();

            $table->date('credit_note_date');

            $table->string('currency', 3)->default('MGA');

            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2);

            $table->string('status', 30)->default('DRAFT');

            $table->text('reason');
            $table->text('notes')->nullable();

            $table->string('attachment')->nullable();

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
            $table->index('credit_note_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_credit_notes');
    }
};
