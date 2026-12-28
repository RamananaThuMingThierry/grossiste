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
        Schema::create('cash_session_payment_summaries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cash_session_id')
                ->constrained('cash_sessions')
                ->restrictOnDelete();

            $table->foreignId('payment_method_id')
                ->constrained('payment_methods')
                ->restrictOnDelete();

            $table->string('payment_method_name', 100);

            $table->string('currency', 3)->default('MGA');

            $table->decimal('opening_amount', 18, 2)
                ->default(0);

            $table->decimal('total_in', 18, 2)
                ->default(0);

            $table->decimal('total_out', 18, 2)
                ->default(0);

            $table->decimal('expected_amount', 18, 2)
                ->default(0);

            $table->decimal('declared_amount', 18, 2)
                ->nullable();

            $table->decimal('difference_amount', 18, 2)
                ->nullable();

            $table->unsignedInteger('movement_count')
                ->default(0);

            $table->timestamp('reconciled_at')->nullable();

            $table->foreignId('reconciled_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique([
                'cash_session_id',
                'payment_method_id',
            ], 'cash_payment_summaries_session_method_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_session_payment_summaries');
    }
};
