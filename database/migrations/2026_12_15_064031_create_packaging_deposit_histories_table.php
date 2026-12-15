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
        Schema::create('packaging_deposit_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('packaging_id')
                    ->constrained()
                    ->restrictOnDelete();

                $table->decimal('previous_amount', 15, 2);
                $table->decimal('new_amount', 15, 2);

                $table->timestamp('effective_at');

                $table->foreignId('changed_by')
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->text('reason')->nullable();

                $table->timestamps();

                $table->index([
                    'packaging_id',
                    'effective_at'
                ], 'packaging_deposit_history_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packaging_deposit_histories');
    }
};
