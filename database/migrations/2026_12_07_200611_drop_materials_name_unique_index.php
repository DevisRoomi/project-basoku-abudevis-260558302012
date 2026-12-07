<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus unique index penuh pada materials.name agar kompatibel dengan SoftDeletes saat admin mengedit nama bahan
     * menjadi nama bahan lain yang pernah dihapus. Identitas unik kanonik tetap dijaga oleh materials.slug
     * dan validasi case-insensitive baris aktif di lapisan aplikasi.
     */
    public function up(): void
    {
        if (Schema::hasIndex('materials', 'materials_name_unique')) {
            Schema::table('materials', function (Blueprint $table): void {
                $table->dropUnique('materials_name_unique');
            });
        }

        try {
            Cache::forget('basoku.materials.all');
        } catch (Throwable) {
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasIndex('materials', ['name'], 'unique')) {
            Schema::table('materials', function (Blueprint $table): void {
                $table->unique('name', 'materials_name_unique');
            });
        }

        try {
            Cache::forget('basoku.materials.all');
        } catch (Throwable) {
        }
    }
};
