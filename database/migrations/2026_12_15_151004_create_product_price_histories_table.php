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
        Schema::create('product_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_price_id')
                ->constrained('product_prices')
                ->restrictOnDelete();

            $table->string('price_type', 30);

            $table->decimal('old_price', 15, 2)
                ->nullable();

            $table->decimal('new_price', 15, 2)->nullable();

            $table->string('currency', 3)->default('MGA');

            $table->text('reason')->nullable();

            $table->foreignId('changed_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('effective_at');

            $table->timestamps();

            $table->index([
                'product_price_id',
                'effective_at',
            ], 'product_price_history_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_price_histories');
    }
};
