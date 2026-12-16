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
        Schema::create('product_packagings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                    ->constrained('products')
                    ->restrictOnDelete();

            $table->foreignId('packaging_id')
                ->constrained('packagings')
                ->restrictOnDelete();

            $table->decimal('quantity_per_packaging', 18, 6)->nullable();

            $table->text('description')->nullable();

            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique([
                'product_id',
                'packaging_id'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_packagings');
    }
};
