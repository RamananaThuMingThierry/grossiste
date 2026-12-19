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
        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();

            $table->string('reference', 50)->unique();

            $table->foreignId('cash_session_id')
                ->constrained('cash_sessions')
                ->restrictOnDelete();

            $table->foreignId('cash_movement_type_id')
                ->constrained('cash_movement_types')
                ->restrictOnDelete();

            $table->foreignId('payment_method_id')
                ->constrained('payment_methods')
                ->restrictOnDelete();

            // Informations historiques
            $table->string('direction', 10);

            $table->decimal('amount', 18, 2);

            $table->string('currency', 3)->default('MGA');

            // Justificatifs
            $table->string('document_reference', 100)
                ->nullable();

            $table->string('external_reference')
                ->nullable();

            $table->text('description')->nullable();
            $table->text('reason')->nullable();

            $table->string('attachment')->nullable();

            // Contre-écriture éventuelle
            $table->foreignId('reversal_of_id')
                ->nullable()
                ->constrained('cash_movements')
                ->restrictOnDelete();

            $table->timestamp('occurred_at');

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index(['cash_session_id', 'occurred_at']);
            $table->index(['cash_session_id', 'payment_method_id']);

            $table->unique('reversal_of_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
    }
};
