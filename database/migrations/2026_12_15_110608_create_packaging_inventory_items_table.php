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
        Schema::create('packaging_inventory_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('packaging_inventory_id')
                ->constrained('packaging_inventories')
                ->restrictOnDelete();

            $table->foreignId('packaging_id')
                ->constrained('packagings')
                ->restrictOnDelete();

            $table->string('condition', 30);

            $table->unsignedBigInteger('expected_quantity')->default(0);

            $table->unsignedBigInteger('counted_quantity')->nullable();

            $table->decimal('unit_cost', 15, 2)->default(0);

            $table->foreignId('counted_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('counted_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique([
                'packaging_inventory_id',
                'packaging_id',
                'condition',
            ], 'packaging_inventory_items_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packaging_inventory_items');
    }
};
