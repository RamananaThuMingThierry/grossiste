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
        if (Schema::hasTable('cash_session_count_items')) {
            Schema::table('cash_session_count_items', function (Blueprint $table): void {
                $table->unique(['cash_session_count_id', 'cash_denomination_id'], 'cash_count_items_count_denomination_unique');
            });

            return;
        }

        Schema::create('cash_session_count_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cash_session_count_id')
                ->constrained('cash_session_counts')
                ->restrictOnDelete();

            $table->foreignId('cash_denomination_id')
                ->constrained('cash_denominations')
                ->restrictOnDelete();

            // Valeurs historiques
            $table->string('denomination_name', 100);

            $table->decimal('denomination_value', 18, 2);

            $table->unsignedInteger('quantity')->default(0);

            $table->decimal('total_amount', 18, 2)->default(0);

            $table->timestamps();

            $table->unique([
                'cash_session_count_id',
                'cash_denomination_id',
            ], 'cash_count_items_count_denomination_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_session_count_items');
    }
};
