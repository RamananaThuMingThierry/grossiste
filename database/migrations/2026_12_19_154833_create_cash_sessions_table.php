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
        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->id();

            $table->string('reference', 50)->unique();

            $table->foreignId('cash_register_id')
                ->constrained('cash_registers')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('currency', 3)->default('MGA');

            $table->string('status', 30)->default('OPEN');

            // Ouverture
            $table->decimal('opening_amount', 18, 2)
                ->default(0);

            $table->timestamp('opened_at');

            $table->foreignId('opened_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('opening_notes')->nullable();

            // Récapitulatif de clôture
            $table->decimal('total_cash_in', 18, 2)
                ->nullable();

            $table->decimal('total_cash_out', 18, 2)
                ->nullable();

            $table->decimal('expected_amount', 18, 2)
                ->nullable();

            $table->decimal('counted_amount', 18, 2)
                ->nullable();

            $table->decimal('difference_amount', 18, 2)
                ->nullable();

            // Demande de clôture
            $table->timestamp('closing_requested_at')
                ->nullable();

            $table->foreignId('closing_requested_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Clôture définitive
            $table->timestamp('closed_at')->nullable();

            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('closing_notes')->nullable();

            // Validation
            $table->timestamp('validated_at')->nullable();

            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Annulation
            $table->timestamp('cancelled_at')->nullable();

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            $table->index(['cash_register_id', 'status']);
            $table->index(['user_id', 'opened_at']);
            $table->index('closed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_sessions');
    }
};
