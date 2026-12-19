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
        Schema::create('cash_session_discrepancies', function (Blueprint $table) {
            $table->id();

            $table->string('reference', 50)->unique();

            $table->foreignId('cash_session_id')
                ->constrained('cash_sessions')
                ->restrictOnDelete();

            $table->foreignId('cash_session_count_id')
                ->nullable()
                ->constrained('cash_session_counts')
                ->restrictOnDelete();

            $table->foreignId('payment_method_id')
                ->constrained('payment_methods')
                ->restrictOnDelete();

            $table->string('type', 30);

            $table->string('status', 30)->default('PENDING');

            $table->decimal('expected_amount', 18, 2);

            $table->decimal('actual_amount', 18, 2);

            $table->decimal('difference_amount', 18, 2);

            $table->string('currency', 3)->default('MGA');

            // Justification
            $table->text('reason')->nullable();

            $table->text('explanation')->nullable();

            $table->string('attachment')->nullable();

            $table->foreignId('reported_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('reported_at');

            // Contrôle
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('reviewed_at')->nullable();

            $table->text('review_notes')->nullable();

            // Régularisation comptable éventuelle
            $table->foreignId('adjustment_movement_id')
                ->nullable()
                ->constrained('cash_movements')
                ->restrictOnDelete();

            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('resolved_at')->nullable();

            $table->text('resolution_notes')->nullable();

            $table->timestamps();

            $table->index(['cash_session_id', 'status']);
            $table->index('reported_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_session_discrepancies');
    }
};
