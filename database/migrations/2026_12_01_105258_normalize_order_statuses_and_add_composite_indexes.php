<?php

use App\Models\Order;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Normalisasi status legacy pesanan ke nilai kanonik huruf kecil bersih & tambah index komposit + FK portabel.
     */
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            DB::table('orders')
                ->select(['id', 'status'])
                ->orderBy('id')
                ->chunkById(500, function ($rows): void {
                    foreach ($rows as $row) {
                        $normalized = Order::normalizeStatus((string) $row->status);
                        if ($normalized !== (string) $row->status) {
                            DB::table('orders')
                                ->where('id', $row->id)
                                ->update(['status' => $normalized]);
                        }
                    }
                });

            Schema::table('orders', function (Blueprint $table): void {
                if (! Schema::hasIndex('orders', 'orders_user_created_index')) {
                    $table->index(['user_id', 'created_at'], 'orders_user_created_index');
                }
                if (! Schema::hasIndex('orders', 'orders_status_created_index')) {
                    $table->index(['status', 'created_at'], 'orders_status_created_index');
                }
            });
        }

        if (Schema::hasTable('saved_recipes')) {
            Schema::table('saved_recipes', function (Blueprint $table): void {
                if (! Schema::hasIndex('saved_recipes', 'saved_recipes_user_created_index')) {
                    $table->index(['user_id', 'created_at'], 'saved_recipes_user_created_index');
                }
            });
        }

        // Tambahkan index FK eksplisit pada driver yang tidak auto-index foreign key (SQLite & PostgreSQL) tanpa duplikat di MySQL
        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table): void {
                if (! Schema::hasIndex('order_items', ['order_id'])) {
                    $table->index('order_id', 'order_items_order_id_index');
                }
                if (! Schema::hasIndex('order_items', ['material_id'])) {
                    $table->index('material_id', 'order_items_material_id_index');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                if (Schema::hasIndex('orders', 'orders_user_created_index')) {
                    $table->dropIndex('orders_user_created_index');
                }
                if (Schema::hasIndex('orders', 'orders_status_created_index')) {
                    $table->dropIndex('orders_status_created_index');
                }
            });
        }

        if (Schema::hasTable('saved_recipes')) {
            Schema::table('saved_recipes', function (Blueprint $table): void {
                if (Schema::hasIndex('saved_recipes', 'saved_recipes_user_created_index')) {
                    $table->dropIndex('saved_recipes_user_created_index');
                }
            });
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table): void {
                if (Schema::hasIndex('order_items', 'order_items_order_id_index')) {
                    $table->dropIndex('order_items_order_id_index');
                }
                if (Schema::hasIndex('order_items', 'order_items_material_id_index')) {
                    $table->dropIndex('order_items_material_id_index');
                }
            });
        }
    }
};
