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
        Schema::create('cash_session_counts', function (Blueprint $table) {
            $table->id();

            $table->string('reference', 50)->unique();

            $table->foreignId('cash_session_id')
                ->constrained('cash_sessions')
                ->restrictOnDelete();

            $table->string('type', 30);

            $table->string('status', 30)->default('DRAFT');

            $table->string('currency', 3)->default('MGA');

            $table->decimal('expected_amount', 18, 2)
                ->nullable();

            $table->decimal('counted_amount', 18, 2)
                ->default(0);

            $table->decimal('difference_amount', 18, 2)
                ->nullable();

            $table->boolean('is_blind_count')->default(true);

            $table->text('notes')->nullable();

            $table->foreignId('counted_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('counted_at')->nullable();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('verified_at')->nullable();

            $table->timestamps();

            $table->index(['cash_session_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_session_counts');
    }
};
