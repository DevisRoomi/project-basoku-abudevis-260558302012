<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('materials', 'core_note')) {
            Schema::table('materials', function (Blueprint $table): void {
                $table->string('core_note', 160)->nullable()->after('core_dose_per_kg');
            });
        }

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
        if (Schema::hasColumn('materials', 'core_note')) {
            Schema::table('materials', function (Blueprint $table): void {
                $table->dropColumn('core_note');
            });
        }

        try {
            Cache::forget('basoku.materials.all');
        } catch (\Throwable) {
        }
    }
};
