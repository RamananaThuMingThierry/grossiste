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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->string('reference', 50)->unique();

            $table->foreignId('stock_id')
                ->constrained('stocks')
                ->restrictOnDelete();

            $table->string('type', 30);

            $table->decimal('quantity_delta', 18, 6);

            $table->decimal('quantity_before', 18, 6);
            $table->decimal('quantity_after', 18, 6);

            $table->decimal('unit_cost', 15, 2)->nullable();

            $table->string('document_reference', 100)
                ->nullable();

            $table->text('reason')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('occurred_at');

            $table->timestamps();

            $table->index(['stock_id', 'occurred_at']);
            $table->index(['type', 'occurred_at']);
            $table->index('document_reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
