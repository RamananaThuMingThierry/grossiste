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
        Schema::table('brands', function (Blueprint $table): void {
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
        });

        Schema::table('units', function (Blueprint $table): void {
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('symbol', 20);
            $table->text('description')->nullable();
            $table->boolean('allows_decimal')->default(false);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
        });

        Schema::table('packaging_types', function (Blueprint $table): void {
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_reusable')->default(false);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table): void {
            $table->dropUnique('brands_code_unique');
            $table->dropUnique('brands_slug_unique');
            $table->dropColumn(['code', 'name', 'slug', 'description', 'logo', 'is_active', 'deleted_at']);
        });

        Schema::table('units', function (Blueprint $table): void {
            $table->dropUnique('units_code_unique');
            $table->dropColumn(['code', 'name', 'symbol', 'description', 'allows_decimal', 'is_active', 'deleted_at']);
        });

        Schema::table('packaging_types', function (Blueprint $table): void {
            $table->dropUnique('packaging_types_code_unique');
            $table->dropColumn(['code', 'name', 'description', 'is_reusable', 'is_active', 'deleted_at']);
        });
    }
};
