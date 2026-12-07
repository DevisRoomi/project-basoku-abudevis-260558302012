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
        if (Schema::hasColumn('orders', 'recipe_configuration_id')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('recipe_configuration_id');
            });
        }

        if (Schema::hasColumn('saved_recipes', 'recipe_configuration_id')) {
            Schema::table('saved_recipes', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('recipe_configuration_id');
            });
        }

        Schema::dropIfExists('recipe_configurations');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('recipe_configurations')) {
            Schema::create('recipe_configurations', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 30)->unique();
                $table->decimal('meat_ratio', 8, 4);
                $table->decimal('flour_ratio', 8, 4);
                $table->decimal('seasoning_ratio', 8, 4);
                $table->decimal('grinding_fee', 12, 2)->default(0.00);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('saved_recipes', 'recipe_configuration_id')) {
            Schema::table('saved_recipes', function (Blueprint $table): void {
                $table->foreignId('recipe_configuration_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('recipe_configurations')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('orders', 'recipe_configuration_id')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->foreignId('recipe_configuration_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('recipe_configurations')
                    ->nullOnDelete();
            });
        }
    }
};
