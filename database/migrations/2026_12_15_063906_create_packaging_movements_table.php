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
        Schema::create('packaging_movements', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();

                $table->foreignId('warehouse_id')
                    ->constrained()
                    ->restrictOnDelete();

                $table->foreignId('packaging_id')
                    ->constrained()
                    ->restrictOnDelete();

                $table->string('type', 30);
                $table->string('condition', 30);

                $table->unsignedBigInteger('quantity');

                $table->string('document_reference', 100)->nullable();
                $table->text('reason')->nullable();

                $table->foreignId('created_by')
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->timestamp('occurred_at');

                $table->timestamps();

                $table->index(['warehouse_id', 'occurred_at']);
                $table->index(['packaging_id', 'occurred_at']);
                $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packaging_movements');
    }
};
