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
        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('stock_id')
                ->constrained('stocks')
                ->restrictOnDelete();

            $table->string('type', 30);

            $table->string('severity', 20)->default('WARNING');

            $table->string('status', 30)->default('OPEN');

            $table->decimal('detected_quantity', 18, 6)
                ->nullable();

            $table->decimal('threshold_quantity', 18, 6)
                ->nullable();

            $table->string('title');

            $table->text('message')->nullable();

            $table->timestamp('detected_at');

            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();

            $table->foreignId('acknowledged_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('resolution_notes')->nullable();

            $table->timestamps();

            $table->index(['stock_id', 'type', 'status']);
            $table->index(['status', 'severity']);
            $table->index('detected_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
    }
};
