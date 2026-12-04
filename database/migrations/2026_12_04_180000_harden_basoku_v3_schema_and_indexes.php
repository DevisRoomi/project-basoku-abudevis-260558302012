<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perkuat skema BASOKU v3:
     * - Perlebar order_items.material_name (150) & unit (30) agar aman di MySQL strict mode
     * - Tambahkan softDeletes() pada orders, order_items, dan materials (menjaga jejak audit & berat kemasan CSV historis)
     * - Tambahkan unique index pada materials.name
     * - Bersihkan indeks redundan pada orders & tambahkan indeks preference untuk agregasi Dashboard
     */
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('material_name', 150)->change();
            $table->string('unit', 30)->change();
            if (! Schema::hasColumn('order_items', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'deleted_at')) {
                $table->softDeletes();
            }
            if (Schema::hasIndex('orders', 'orders_status_index')) {
                $table->dropIndex('orders_status_index');
            }
            if (Schema::hasIndex('orders', 'orders_customer_phone_index')) {
                $table->dropIndex('orders_customer_phone_index');
            }
            if (! Schema::hasIndex('orders', 'orders_preference_index')) {
                $table->index('preference', 'orders_preference_index');
            }
        });

        Schema::table('materials', function (Blueprint $table): void {
            if (! Schema::hasColumn('materials', 'deleted_at')) {
                $table->softDeletes();
            }
            if (! Schema::hasIndex('materials', ['name'], 'unique')) {
                $table->unique('name', 'materials_name_unique');
            }
        });

        try {
            Cache::forget('basoku.materials.all');
        } catch (\Throwable) {
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table): void {
            if (Schema::hasIndex('materials', 'materials_name_unique')) {
                $table->dropUnique('materials_name_unique');
            }
            if (Schema::hasColumn('materials', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasIndex('orders', 'orders_preference_index')) {
                $table->dropIndex('orders_preference_index');
            }
            if (! Schema::hasIndex('orders', 'orders_status_index')) {
                $table->index('status', 'orders_status_index');
            }
            if (! Schema::hasIndex('orders', 'orders_customer_phone_index')) {
                $table->index('customer_phone', 'orders_customer_phone_index');
            }
            if (Schema::hasColumn('orders', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        Schema::table('order_items', function (Blueprint $table): void {
            if (Schema::hasColumn('order_items', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
            $table->string('material_name', 100)->change();
            $table->string('unit', 20)->change();
        });

        try {
            Cache::forget('basoku.materials.all');
        } catch (\Throwable) {
        }
    }
};
