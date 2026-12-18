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
        Schema::create('supplier_credit_notes', function (Blueprint $table) {
            $table->id();

            $table->string('reference', 50)->unique();

            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->restrictOnDelete();

            $table->foreignId('supplier_invoice_id')
                ->nullable()
                ->constrained('supplier_invoices')
                ->restrictOnDelete();

            $table->foreignId('supplier_return_id')
                ->nullable()
                ->constrained('supplier_returns')
                ->restrictOnDelete();

            $table->string('credit_note_number', 100);

            $table->date('credit_note_date');

            $table->string('currency', 3)->default('MGA');

            $table->decimal('subtotal', 18, 2);

            $table->decimal('tax_amount', 18, 2)
                ->default(0);

            $table->decimal('total_amount', 18, 2);

            $table->string('status', 30)->default('DRAFT');

            $table->text('reason');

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

            $table->unique([
                'supplier_id',
                'credit_note_number'
            ], 'supplier_credit_note_number_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_credit_notes');
    }
};
