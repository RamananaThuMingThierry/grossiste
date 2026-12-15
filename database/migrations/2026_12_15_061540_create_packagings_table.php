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
        if (Schema::hasTable('packagings')) {
            Schema::table('packagings', function (Blueprint $table): void {
                if (! Schema::hasColumn('packagings', 'packaging_type_id')) {
                    $table->foreignId('packaging_type_id')
                        ->nullable()
                        ->constrained('packaging_types')
                        ->restrictOnDelete();
                }

                if (! Schema::hasColumn('packagings', 'code')) {
                    $table->string('code', 50)->nullable()->unique();
                }
            });

            return;
        }

        Schema::create('packagings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('packaging_type_id')
                ->constrained('packaging_types')
                ->restrictOnDelete();

            $table->string('code', 50)->unique();
            $table->string('name');
            $table->text('description')->nullable();

            $table->string('size', 30)->nullable();
            $table->string('material', 50)->nullable();
            $table->string('image')->nullable();

            $table->boolean('is_reusable')->default(false);
            $table->boolean('is_returnable')->default(false);
            $table->boolean('is_deposit_required')->default(false);

            // Valeur comptable de la consigne
            $table->decimal('deposit_amount', 15, 2)->default(0);

            // Valeur d'acquisition de l'emballage
            $table->decimal('cost_price', 15, 2)->default(0);

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index([
                'packaging_type_id',
                'is_active',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packagings');
    }
};
