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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_type_id')
                ->constrained('customer_types')
                ->restrictOnDelete();

            $table->foreignId('customer_group_id')
                ->nullable()
                ->constrained('customer_groups')
                ->restrictOnDelete();

            // Identification
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('legal_name')->nullable();

            // Informations personnelles
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();

            // Informations fiscales
            $table->string('nif', 50)->nullable();
            $table->string('stat', 50)->nullable();
            $table->string('rcs', 50)->nullable();

            // Coordonnées
            $table->string('phone', 30)->nullable();
            $table->string('secondary_phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();

            // Photo ou logo
            $table->string('image')->nullable();

            // Informations complémentaires
            $table->string('currency', 3)->default('MGA');
            $table->text('description')->nullable();
            $table->text('notes')->nullable();

            $table->boolean('is_active')->default(true);

            // Traçabilité
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['customer_type_id', 'is_active']);
            $table->index(['customer_group_id', 'is_active']);
            $table->index('name');
            $table->index('phone');
            $table->index('nif');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
