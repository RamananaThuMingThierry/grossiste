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
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                    ->constrained('products')
                    ->cascadeOnDelete();

            $table->string('path');

            $table->string('disk', 30)->default('public');

            $table->string('original_name')->nullable();
            $table->string('mime_type', 100)->nullable();

            $table->unsignedBigInteger('size')->nullable();

            $table->string('alt_text')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->boolean('is_primary')->default(false);

            $table->timestamps();

            $table->index(['product_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
