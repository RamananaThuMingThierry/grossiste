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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                    ->constrained('categories')
                    ->restrictOnDelete();

                $table->foreignId('brand_id')
                    ->nullable()
                    ->constrained('brands')
                    ->restrictOnDelete();

                $table->foreignId('base_unit_id')
                    ->constrained('units')
                    ->restrictOnDelete();

                $table->string('code', 50)->unique();
                $table->string('name');
                $table->string('slug')->unique();

                $table->text('description')->nullable();

                $table->string('reference', 100)->nullable();
                $table->string('image')->nullable();

                $table->boolean('track_stock')->default(true);
                $table->boolean('is_active')->default(true);

                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

                $table->timestamps();
                $table->softDeletes();

                $table->index(['category_id', 'is_active']);
                $table->index(['brand_id', 'is_active']);
                $table->index('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
