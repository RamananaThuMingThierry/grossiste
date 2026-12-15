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
        Schema::create('packaging_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')
                    ->constrained()
                    ->restrictOnDelete();

                $table->foreignId('packaging_id')
                    ->constrained()
                    ->restrictOnDelete();

                $table->unsignedBigInteger('full_quantity')->default(0);
                $table->unsignedBigInteger('empty_quantity')->default(0);
                $table->unsignedBigInteger('damaged_quantity')->default(0);

                $table->unsignedBigInteger('minimum_quantity')->default(0);

                $table->timestamp('last_counted_at')->nullable();

                $table->timestamps();

                $table->unique([
                    'warehouse_id',
                    'packaging_id'
                ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packaging_stocks');
    }
};
