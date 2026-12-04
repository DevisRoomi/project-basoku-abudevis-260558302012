<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('materials', function (Blueprint $table): void {
            if (! Schema::hasColumn('materials', 'is_core')) {
                $table->boolean('is_core')->default(false)->after('is_available');
            }
            if (! Schema::hasColumn('materials', 'core_dose_per_kg')) {
                $table->decimal('core_dose_per_kg', 8, 2)->nullable()->after('is_core');
            }
        });

        // Jalankan backfill & penambahan bahan hanya jika tabel materials sudah terisi (produksi / FlyEnv).
        // Database kosong pada RefreshDatabase test akan diisi oleh MaterialSeeder secara bersih.
        if (DB::table('materials')->exists()) {
            DB::transaction(function (): void {
                $now = now();

                // 1. Ubah Bawang Merah Goreng menjadi curah (timbang pas los: 30g @ Rp80/g = Rp2.400 -> bulat Rp2.500)
                DB::table('materials')
                    ->where('slug', 'bawang-merah-goreng')
                    ->update([
                        'selling_mode' => 'curah',
                        'is_core' => true,
                        'core_dose_per_kg' => 30.00,
                        'updated_at' => $now,
                    ]);

                // 2. Tandai seluruh bahan struktural (daging & tepung) sebagai Inti
                DB::table('materials')
                    ->whereIn('slug', [
                        'daging-sapi',
                        'daging-ayam',
                        'tepung-tapioka',
                        'tepung-probakso',
                        'tepung-terigu',
                        'tepung-sagu',
                    ])
                    ->update([
                        'is_core' => true,
                        'updated_at' => $now,
                    ]);

                // 3. Tandai bumbu & pengikat racikan umum yang sudah ada beserta takaran acuan per 1 kg daging
                $existingCoreSeasonings = [
                    'bawang-putih-kupas' => 30.00,
                    'garam-kasar' => 20.00,
                    'penyedap-masako' => 2.00,
                    'merica-bubuk-sachet' => 1.00,
                    'telur-ayam' => 1.00,
                ];

                foreach ($existingCoreSeasonings as $slug => $dosePerKg) {
                    DB::table('materials')
                        ->where('slug', $slug)
                        ->update([
                            'is_core' => true,
                            'core_dose_per_kg' => $dosePerKg,
                            'updated_at' => $now,
                        ]);
                }

                // 4. Tambahkan 6 bahan baru secara idempoten (tidak menimpa harga bila admin sudah mengedit)
                $newMaterials = [
                    [
                        'slug' => 'micin-sasa',
                        'name' => 'Micin Sasa (MSG)',
                        'category' => 'penyedap',
                        'selling_mode' => 'satuan',
                        'unit' => 'Sachet',
                        'package_unit' => 'Sachet',
                        'package_weight' => 14.00,
                        'package_price' => 1000.00,
                        'price' => 1000.00,
                        'is_available' => true,
                        'is_core' => true,
                        'core_dose_per_kg' => 1.00,
                    ],
                    [
                        'slug' => 'mie-soun-putih-standar',
                        'name' => 'Mie Soun Putih (Standar)',
                        'category' => 'tambahan',
                        'selling_mode' => 'kemasan',
                        'unit' => 'Pack',
                        'package_unit' => 'Pack',
                        'package_weight' => 200.00,
                        'package_price' => 7000.00,
                        'price' => 35.00,
                        'is_available' => true,
                        'is_core' => false,
                        'core_dose_per_kg' => null,
                    ],
                    [
                        'slug' => 'mie-soun-putih-besar',
                        'name' => 'Mie Soun Putih (Besar)',
                        'category' => 'tambahan',
                        'selling_mode' => 'kemasan',
                        'unit' => 'Pack',
                        'package_unit' => 'Pack',
                        'package_weight' => 250.00,
                        'package_price' => 10000.00,
                        'price' => 40.00,
                        'is_available' => true,
                        'is_core' => false,
                        'core_dose_per_kg' => null,
                    ],
                    [
                        'slug' => 'saos-bakso',
                        'name' => 'Saos Bakso / Sambal',
                        'category' => 'tambahan',
                        'selling_mode' => 'kemasan',
                        'unit' => 'Botol',
                        'package_unit' => 'Botol',
                        'package_weight' => 300.00,
                        'package_price' => 10000.00,
                        'price' => 33.33,
                        'is_available' => true,
                        'is_core' => false,
                        'core_dose_per_kg' => null,
                    ],
                    [
                        'slug' => 'kecap-manis',
                        'name' => 'Kecap Manis',
                        'category' => 'tambahan',
                        'selling_mode' => 'kemasan',
                        'unit' => 'Pouch',
                        'package_unit' => 'Pouch',
                        'package_weight' => 220.00,
                        'package_price' => 12000.00,
                        'price' => 54.55,
                        'is_available' => true,
                        'is_core' => false,
                        'core_dose_per_kg' => null,
                    ],
                    [
                        'slug' => 'daun-seledri',
                        'name' => 'Daun Seledri',
                        'category' => 'tambahan',
                        'selling_mode' => 'satuan',
                        'unit' => 'Ikat',
                        'package_unit' => 'Ikat',
                        'package_weight' => 50.00,
                        'package_price' => 2500.00,
                        'price' => 2500.00,
                        'is_available' => true,
                        'is_core' => false,
                        'core_dose_per_kg' => null,
                    ],
                ];

                foreach ($newMaterials as $item) {
                    $exists = DB::table('materials')
                        ->where('slug', $item['slug'])
                        ->orWhere('name', $item['name'])
                        ->exists();

                    if (! $exists) {
                        DB::table('materials')->insert(array_merge($item, [
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]));
                    }
                }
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
        $columnsToDrop = array_values(array_filter(
            ['is_core', 'core_dose_per_kg'],
            fn (string $column): bool => Schema::hasColumn('materials', $column)
        ));

        if ($columnsToDrop !== []) {
            Schema::table('materials', function (Blueprint $table) use ($columnsToDrop): void {
                $table->dropColumn($columnsToDrop);
            });
        }

        try {
            Cache::forget('basoku.materials.all');
        } catch (\Throwable) {
        }
    }
};
