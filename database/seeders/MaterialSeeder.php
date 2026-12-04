<?php

namespace Database\Seeders;

use App\Models\Material;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MaterialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Data bersumber resmi dari:
     * - Dokumen 3: DOKUMENTASI DATA HARGA BAHAN BAKSO DAN PEMETAAN KATALOG BASOKU
     * - Dokumen 4: DOKUMENTASI FORMULA ACUAN, LOGIKA PERHITUNGAN BIAYA, DAN IMPLEMENTASI KALKULATOR BASOKU
     * - Validasi lapangan kios bahan & selepan Pasar Klakah (7 bumbu inti + pelengkap penyajian)
     *
     * Seeder ini bersifat idempoten (berbasis slug kanonik) agar perubahan nama di panel admin tidak memicu duplikasi.
     */
    public function run(): void
    {
        $materials = [
            [
                'slug' => 'daging-sapi',
                'name' => 'Daging Sapi',
                'category' => 'daging',
                'selling_mode' => 'curah',
                'unit' => 'Kg',
                'package_unit' => 'Kg',
                'package_weight' => 1000.00,
                'package_price' => 140000.00,
                'price' => 140.00,
                'is_available' => true,
                'is_core' => true,
                'core_dose_per_kg' => null,
            ],
            [
                'slug' => 'daging-ayam',
                'name' => 'Daging Ayam',
                'category' => 'daging',
                'selling_mode' => 'curah',
                'unit' => 'Kg',
                'package_unit' => 'Kg',
                'package_weight' => 1000.00,
                'package_price' => 40000.00,
                'price' => 40.00,
                'is_available' => true,
                'is_core' => true,
                'core_dose_per_kg' => null,
            ],
            [
                'slug' => 'tepung-tapioka',
                'name' => 'Tepung Tapioka',
                'category' => 'tepung',
                'selling_mode' => 'kemasan',
                'unit' => 'Pack',
                'package_unit' => 'Pack',
                'package_weight' => 500.00,
                'package_price' => 9000.00,
                'price' => 18.00,
                'is_available' => true,
                'is_core' => true,
                'core_dose_per_kg' => null,
            ],
            [
                'slug' => 'tepung-probakso',
                'name' => 'Tepung ProBakso',
                'category' => 'tepung',
                'selling_mode' => 'kemasan',
                'unit' => 'Pack',
                'package_unit' => 'Pack',
                'package_weight' => 250.00,
                'package_price' => 10000.00,
                'price' => 40.00,
                'is_available' => true,
                'is_core' => true,
                'core_dose_per_kg' => null,
            ],
            [
                'slug' => 'tepung-terigu',
                'name' => 'Tepung Terigu',
                'category' => 'tepung',
                'selling_mode' => 'kemasan',
                'unit' => 'Pack',
                'package_unit' => 'Pack',
                'package_weight' => 500.00,
                'package_price' => 6000.00,
                'price' => 12.00,
                'is_available' => true,
                'is_core' => true,
                'core_dose_per_kg' => null,
            ],
            [
                'slug' => 'tepung-sagu',
                'name' => 'Tepung Sagu',
                'category' => 'tepung',
                'selling_mode' => 'kemasan',
                'unit' => 'Pack',
                'package_unit' => 'Pack',
                'package_weight' => 250.00,
                'package_price' => 6000.00,
                'price' => 24.00,
                'is_available' => true,
                'is_core' => true,
                'core_dose_per_kg' => null,
            ],
            [
                'slug' => 'bawang-putih-kupas',
                'name' => 'Bawang Putih Kupas',
                'category' => 'bumbu',
                'selling_mode' => 'curah',
                'unit' => 'Pack',
                'package_unit' => 'Pack',
                'package_weight' => 100.00,
                'package_price' => 4000.00,
                'price' => 40.00,
                'is_available' => true,
                'is_core' => true,
                'core_dose_per_kg' => 30.00,
            ],
            [
                'slug' => 'bawang-merah-goreng',
                'name' => 'Bawang Merah Goreng',
                'category' => 'bumbu',
                'selling_mode' => 'curah',
                'unit' => 'Pack',
                'package_unit' => 'Pack',
                'package_weight' => 100.00,
                'package_price' => 8000.00,
                'price' => 80.00,
                'is_available' => true,
                'is_core' => true,
                'core_dose_per_kg' => 30.00,
            ],
            [
                'slug' => 'garam-kasar',
                'name' => 'Garam Kasar',
                'category' => 'bumbu',
                'selling_mode' => 'curah',
                'unit' => 'Pack',
                'package_unit' => 'Pack',
                'package_weight' => 250.00,
                'package_price' => 1500.00,
                'price' => 6.00,
                'is_available' => true,
                'is_core' => true,
                'core_dose_per_kg' => 20.00,
            ],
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
                'slug' => 'penyedap-masako',
                'name' => 'Penyedap Masako',
                'category' => 'penyedap',
                'selling_mode' => 'satuan',
                'unit' => 'Sachet',
                'package_unit' => 'Sachet',
                'package_weight' => 9.00,
                'package_price' => 500.00,
                'price' => 500.00,
                'is_available' => true,
                'is_core' => true,
                'core_dose_per_kg' => 2.00,
            ],
            [
                'slug' => 'merica-bubuk-sachet',
                'name' => 'Merica Bubuk Sachet',
                'category' => 'bumbu',
                'selling_mode' => 'satuan',
                'unit' => 'Sachet',
                'package_unit' => 'Sachet',
                'package_weight' => 4.00,
                'package_price' => 1000.00,
                'price' => 1000.00,
                'is_available' => true,
                'is_core' => true,
                'core_dose_per_kg' => 1.00,
            ],
            [
                'slug' => 'telur-ayam',
                'name' => 'Telur Ayam',
                'category' => 'pengikat',
                'selling_mode' => 'satuan',
                'unit' => 'Butir',
                'package_unit' => 'Butir',
                'package_weight' => 60.00,
                'package_price' => 2500.00,
                'price' => 2500.00,
                'is_available' => true,
                'is_core' => true,
                'core_dose_per_kg' => 1.00,
            ],
            [
                'slug' => 'pengenyal-sobaso',
                'name' => 'Pengenyal Sobaso',
                'category' => 'tambahan',
                'selling_mode' => 'satuan',
                'unit' => 'Sachet',
                'package_unit' => 'Sachet',
                'package_weight' => 32.00,
                'package_price' => 4500.00,
                'price' => 4500.00,
                'is_available' => true,
                'is_core' => false,
                'core_dose_per_kg' => null,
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

        // Non-destruktif & atomik: hanya tambahkan bahan yang belum ada agar harga/stok/flag custom admin tidak tertimpa saat db:seed diulang
        DB::transaction(function () use ($materials): void {
            if (! Material::withTrashed()->where('slug', 'garam-kasar')->exists()) {
                Material::where('name', 'Garam Halus')->update([
                    'slug' => 'garam-kasar',
                    'name' => 'Garam Kasar',
                    'selling_mode' => 'curah',
                    'unit' => 'Pack',
                    'package_unit' => 'Pack',
                    'package_weight' => 250.00,
                    'package_price' => 1500.00,
                    'price' => 6.00,
                    'is_core' => true,
                    'core_dose_per_kg' => 20.00,
                ]);
            }

            foreach ($materials as $item) {
                $existing = Material::withTrashed()->where('slug', $item['slug'])->first()
                    ?? Material::withTrashed()->where('name', $item['name'])->first();

                if (! $existing) {
                    Material::create($item);

                    continue;
                }

                // Hanya lengkapi kolom metadata wajib yang masih kosong tanpa menimpa harga/stok/nama/flag admin
                $patch = [];
                if (empty($existing->slug) && ! Material::withTrashed()->where('slug', $item['slug'])->exists()) {
                    $patch['slug'] = $item['slug'];
                }
                if ($existing->core_dose_per_kg === null && $item['core_dose_per_kg'] !== null && $existing->is_core) {
                    $patch['core_dose_per_kg'] = $item['core_dose_per_kg'];
                }
                if ($patch !== []) {
                    $existing->update($patch);
                }
            }
        });

        Material::clearCache();
    }
}
