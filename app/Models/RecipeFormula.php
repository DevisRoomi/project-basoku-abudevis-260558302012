<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RecipeFormula extends Model
{
    use HasFactory;

    public const CACHE_KEY = 'basoku.recipe_formulas.all';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'recipe_formulas';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'meat_ratio',
        'flour_ratio',
        'spice_ratio',
        'is_simulation',
        'description',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meat_ratio' => 'decimal:4',
            'flour_ratio' => 'decimal:4',
            'spice_ratio' => 'decimal:4',
            'is_simulation' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (): null => self::clearCache());
        static::deleted(fn (): null => self::clearCache());
    }

    /**
     * Ambil seluruh formula rasio dengan cache + memoization per-request dan fallback aman langsung ke DB bila cache bermasalah.
     *
     * @return EloquentCollection<int, RecipeFormula>
     */
    public static function cachedAll(): EloquentCollection
    {
        $cached = null;

        try {
            $cached = Cache::memo()->get(self::CACHE_KEY);
        } catch (\Throwable) {
            return self::query()->orderBy('id')->get();
        }

        if (is_array($cached)) {
            return self::hydrate($cached);
        }

        if ($cached !== null) {
            self::clearCache();
        }

        $formulas = self::query()->orderBy('id')->get();

        try {
            Cache::memo()->put(
                self::CACHE_KEY,
                $formulas->map(fn (self $formula): array => $formula->getAttributes())->all(),
                now()->addMinutes(10)
            );
        } catch (\Throwable) {
            // Abaikan kegagalan penulisan cache agar query DB tetap mengembalikan data sah
        }

        return $formulas;
    }

    /**
     * Bersihkan cache formula rasio pada store maupun memoization per-request.
     */
    public static function clearCache(): null
    {
        try {
            Cache::memo()->forget(self::CACHE_KEY);
        } catch (\Throwable) {
            // Abaikan bila cache store belum siap
        }

        return null;
    }

    /**
     * Hitung format rasio Daging : Tepung yang disederhanakan (mis. "5 : 1", "1 : 1", "1 : 2").
     */
    public function formattedMeatFlourRatio(): string
    {
        return self::formatRatio((float) $this->meat_ratio, (float) $this->flour_ratio);
    }

    /**
     * Normalisasi rasio tepung terhadap acuan 1 bagian daging agar selalu konsisten meski meat_ratio != 1.0.
     */
    public static function normalizedFlourRatio(float $meatRatio, float $flourRatio): float
    {
        return $meatRatio > 0 ? max(0.0, $flourRatio / $meatRatio) : max(0.0, $flourRatio);
    }

    /**
     * Faktor skala bumbu relatif terhadap acuan dasar 5% (0.05) per 1 kg daging.
     * Contoh: Enak (0.05) -> 1.0x, Seimbang (0.08) -> 1.6x, Ekonomis (0.12) -> 2.4x.
     */
    public static function spiceScaleFactor(float $normalizedSpiceRatio): float
    {
        return round(max(0.0, $normalizedSpiceRatio) / 0.05, 6);
    }

    /**
     * Ambil urutan rapi seluruh bahan bumbu/pengikat inti aktif dari koleksi Material
     * (7 bumbu standar pasar di depan, diikuti bahan inti kustom yang diaktifkan admin).
     *
     * @param  EloquentCollection<int, Material>  $materials
     * @return Collection<int, Material>
     */
    public static function orderedCoreSeasonings(EloquentCollection $materials): Collection
    {
        $priorityOrder = array_flip(Material::DEFAULT_SEASONING_SLUGS);

        return $materials
            ->filter(fn (Material $material): bool => $material->isCoreSeasoningMaterial())
            ->sortBy(function (Material $material) use ($priorityOrder): string {
                $slug = (string) $material->slug;
                $rank = $priorityOrder[$slug] ?? 99;

                return sprintf('%02d|%s', $rank, strtolower((string) $material->name));
            })
            ->values();
    }

    /**
     * Definisi fallback 7 bumbu racikan umum jika tabel materials sedang kosong.
     *
     * @return list<array{slug: string, name: string, selling_mode: string, dose_per_kg: float, unit: string, package_weight: float, package_price: float, price_per_gram: float}>
     */
    public static function fallbackCoreSeasonings(): array
    {
        return [
            ['slug' => 'bawang-putih-kupas', 'name' => 'Bawang Putih Kupas', 'selling_mode' => 'curah', 'dose_per_kg' => 30.0, 'unit' => 'Pack', 'package_weight' => 100.0, 'package_price' => 4000.0, 'price_per_gram' => 40.0],
            ['slug' => 'bawang-merah-goreng', 'name' => 'Bawang Merah Goreng', 'selling_mode' => 'curah', 'dose_per_kg' => 30.0, 'unit' => 'Pack', 'package_weight' => 100.0, 'package_price' => 8000.0, 'price_per_gram' => 80.0],
            ['slug' => 'garam-kasar', 'name' => 'Garam Kasar', 'selling_mode' => 'curah', 'dose_per_kg' => 20.0, 'unit' => 'Pack', 'package_weight' => 250.0, 'package_price' => 1500.0, 'price_per_gram' => 6.0],
            ['slug' => 'micin-sasa', 'name' => 'Micin Sasa (MSG)', 'selling_mode' => 'satuan', 'dose_per_kg' => 1.0, 'unit' => 'Sachet', 'package_weight' => 14.0, 'package_price' => 1000.0, 'price_per_gram' => 71.43],
            ['slug' => 'penyedap-masako', 'name' => 'Penyedap Masako', 'selling_mode' => 'satuan', 'dose_per_kg' => 2.0, 'unit' => 'Sachet', 'package_weight' => 9.0, 'package_price' => 500.0, 'price_per_gram' => 55.56],
            ['slug' => 'merica-bubuk-sachet', 'name' => 'Merica Bubuk Sachet', 'selling_mode' => 'satuan', 'dose_per_kg' => 1.0, 'unit' => 'Sachet', 'package_weight' => 4.0, 'package_price' => 1000.0, 'price_per_gram' => 250.0],
            ['slug' => 'telur-ayam', 'name' => 'Telur Ayam', 'selling_mode' => 'satuan', 'dose_per_kg' => 1.0, 'unit' => 'Butir', 'package_weight' => 60.0, 'package_price' => 2500.0, 'price_per_gram' => 41.67],
        ];
    }

    /**
     * Simulasi takaran seluruh bumbu inti aktif untuk acuan 1 kg daging (dipakai di panel admin /admin/resep).
     *
     * @param  EloquentCollection<int, Material>|null  $materials
     * @return list<array{slug: string, name: string, amount_label: string}>
     */
    public static function simulateCoreSeasoningsPerKg(float $meatRatio, float $spiceRatio, ?EloquentCollection $materials = null): array
    {
        $normalizedSpice = self::normalizedSpiceRatio($meatRatio, $spiceRatio);
        $spiceScale = self::spiceScaleFactor($normalizedSpice);
        $pool = $materials ?? Material::cachedAll();
        $coreSeasonings = self::orderedCoreSeasonings($pool);

        $rows = [];

        if ($pool->isNotEmpty()) {
            foreach ($coreSeasonings as $material) {
                $dosePerKg = $material->effectiveCoreDosePerKg();
                if ($material->isUnitBased()) {
                    $qty = ($spiceScale > 0.0 && $dosePerKg > 0.0)
                        ? max(1, (int) ceil(round($dosePerKg * $spiceScale, 6)))
                        : 0;
                    $amountLabel = $qty.' '.$material->effectivePackageUnit();
                } else {
                    $grams = round($dosePerKg * $spiceScale, 1);
                    $amountLabel = ((float) ((int) $grams) === $grams
                        ? number_format($grams, 0, ',', '.')
                        : number_format($grams, 1, ',', '.')).'g';
                }

                $rows[] = [
                    'slug' => (string) $material->slug,
                    'name' => (string) $material->name,
                    'amount_label' => $amountLabel,
                ];
            }

            return $rows;
        }

        foreach (self::fallbackCoreSeasonings() as $spec) {
            if ($spec['selling_mode'] === 'satuan') {
                $qty = ($spiceScale > 0.0 && $spec['dose_per_kg'] > 0.0)
                    ? max(1, (int) ceil(round($spec['dose_per_kg'] * $spiceScale, 6)))
                    : 0;
                $amountLabel = $qty.' '.$spec['unit'];
            } else {
                $grams = round($spec['dose_per_kg'] * $spiceScale, 1);
                $amountLabel = ((float) ((int) $grams) === $grams
                    ? number_format($grams, 0, ',', '.')
                    : number_format($grams, 1, ',', '.')).'g';
            }

            $rows[] = [
                'slug' => $spec['slug'],
                'name' => $spec['name'],
                'amount_label' => $amountLabel,
            ];
        }

        return $rows;
    }

    /**
     * Metadata bumbu inti aktif untuk pratinjau dinamis di modal edit /admin/resep.
     *
     * @param  EloquentCollection<int, Material>|null  $materials
     * @return list<array{slug: string, name: string, is_unit_based: bool, dose_per_kg: float, unit_label: string}>
     */
    public static function coreSeasoningsMeta(?EloquentCollection $materials = null): array
    {
        $pool = $materials ?? Material::cachedAll();
        $coreSeasonings = self::orderedCoreSeasonings($pool);

        if ($pool->isNotEmpty()) {
            return $coreSeasonings->map(fn (Material $material): array => [
                'slug' => (string) $material->slug,
                'name' => (string) $material->name,
                'is_unit_based' => $material->isUnitBased(),
                'dose_per_kg' => $material->effectiveCoreDosePerKg(),
                'unit_label' => $material->isUnitBased() ? $material->effectivePackageUnit() : 'g',
            ])->values()->all();
        }

        return array_map(static fn (array $spec): array => [
            'slug' => $spec['slug'],
            'name' => $spec['name'],
            'is_unit_based' => $spec['selling_mode'] === 'satuan',
            'dose_per_kg' => (float) $spec['dose_per_kg'],
            'unit_label' => $spec['selling_mode'] === 'satuan' ? $spec['unit'] : 'g',
        ], self::fallbackCoreSeasonings());
    }

    /**
     * Normalisasi rasio bumbu terhadap acuan 1 bagian daging.
     */
    public static function normalizedSpiceRatio(float $meatRatio, float $spiceRatio): float
    {
        return $meatRatio > 0 ? max(0.0, $spiceRatio / $meatRatio) : max(0.0, $spiceRatio);
    }

    /**
     * Format persentase tepung terhadap daging secara ringkas (mis. "20%", "100%", "12,5%").
     */
    public function flourPercentageLabel(): string
    {
        return self::formatPercentage(self::normalizedFlourRatio((float) $this->meat_ratio, (float) $this->flour_ratio));
    }

    /**
     * Sederhanakan pasangan rasio daging dan tepung dengan FPB/GCD.
     */
    public static function formatRatio(float $meatRatio, float $flourRatio): string
    {
        $meatUnits = max(1, (int) round($meatRatio * 1000));
        $flourUnits = max(0, (int) round($flourRatio * 1000));

        if ($flourUnits === 0) {
            return '1 : 0';
        }

        $a = $meatUnits;
        $b = $flourUnits;
        while ($b !== 0) {
            $tmp = $a % $b;
            $a = $b;
            $b = $tmp;
        }
        $gcd = max(1, $a);

        return ($meatUnits / $gcd).' : '.($flourUnits / $gcd);
    }

    /**
     * Format angka rasio desimal menjadi teks persentase bersih.
     */
    public static function formatPercentage(float $ratio): string
    {
        $pct = round($ratio * 100, 1);

        return ((float) ((int) $pct) === $pct
            ? (string) ((int) $pct)
            : str_replace('.', ',', (string) $pct)).'%';
    }

    /**
     * Format contoh takaran tepung per acuan 1 kg daging (mis. "1 kg daging + 200g tepung" atau "1 kg daging + 2 kg tepung").
     */
    public static function formatPerKgExample(float $flourRatio, float $meatRatio = 1.0): string
    {
        $normalizedFlour = self::normalizedFlourRatio($meatRatio, $flourRatio);
        $flourGrams = (int) round(1000 * max(0.0, $normalizedFlour));

        if ($flourGrams >= 1000) {
            $kg = $flourGrams / 1000;
            $kgText = ((float) ((int) $kg) === $kg)
                ? (string) ((int) $kg)
                : str_replace('.', ',', rtrim(rtrim(number_format($kg, 2, '.', ''), '0'), '.'));

            return "1 kg daging + {$kgText} kg tepung";
        }

        return '1 kg daging + '.number_format($flourGrams, 0, ',', '.').'g tepung';
    }

    /**
     * Ambil urutan preset formula aktif (enak, seimbang, ekonomis) dari database dengan fallback aman.
     *
     * @return array<string, array{code: string, name: string, description: string, meat_ratio: float, flour_ratio: float, spice_ratio: float, flour_pct: string, ratio_label: string, explicit_ratio: string, per_kg_example: string, is_simulation: bool}>
     */
    public static function orderedPresets(): array
    {
        $defaults = self::defaultFormulas();
        $order = ['enak', 'seimbang', 'ekonomis'];

        try {
            $dbFormulas = self::cachedAll()
                ->whereIn('code', $order)
                ->keyBy('code');
        } catch (\Throwable $e) {
            Log::error('RecipeFormula::orderedPresets gagal memuat formula dari database.', [
                'error' => $e->getMessage(),
            ]);
            $dbFormulas = collect();
        }

        $presets = [];
        foreach ($order as $code) {
            $db = $dbFormulas->get($code);
            $fallback = $defaults[$code];

            $meatRatio = (float) ($db?->meat_ratio ?? $fallback['meat_ratio']);
            $flourRatio = (float) ($db?->flour_ratio ?? $fallback['flour_ratio']);
            $spiceRatio = (float) ($db?->spice_ratio ?? $fallback['spice_ratio']);
            $normalizedFlour = self::normalizedFlourRatio($meatRatio, $flourRatio);
            $ratioLabel = self::formatRatio($meatRatio, $flourRatio);

            $presets[$code] = [
                'code' => $code,
                'name' => (string) ($db?->name ?? $fallback['name']),
                'description' => (string) ($db?->description ?: $fallback['description']),
                'meat_ratio' => $meatRatio,
                'flour_ratio' => $flourRatio,
                'spice_ratio' => $spiceRatio,
                'flour_pct' => self::formatPercentage($normalizedFlour),
                'ratio_label' => $ratioLabel,
                'explicit_ratio' => "Daging {$ratioLabel} Tepung",
                'per_kg_example' => self::formatPerKgExample($flourRatio, $meatRatio),
                'is_simulation' => (bool) ($db ? $db->is_simulation : $fallback['is_simulation']),
            ];
        }

        return $presets;
    }

    /**
     * Nilai rasio bawaan resmi kios BASOKU (acuan per 1 kg daging) jika database kosong atau dipulihkan ke standar.
     *
     * @return array<string, array{name: string, meat_ratio: float, flour_ratio: float, spice_ratio: float, is_simulation: bool, description: string}>
     */
    public static function defaultFormulas(): array
    {
        return [
            'seimbang' => [
                'name' => 'Racikan Seimbang',
                'meat_ratio' => 1.0000,
                'flour_ratio' => 1.0000,
                'spice_ratio' => 0.0800,
                'is_simulation' => false,
                'description' => 'Rasio seimbang 1:1 antara daging dan tepung (100%) dengan takaran bumbu 8%. Rasa daging tetap terasa, tekstur kenyal pas, dan gurihnya seimbang—paling populer untuk jualan harian maupun stok rumahan.',
            ],
            'enak' => [
                'name' => 'Racikan Enak (Spesial Daging)',
                'meat_ratio' => 1.0000,
                'flour_ratio' => 0.2000,
                'spice_ratio' => 0.0500,
                'is_simulation' => false,
                'description' => 'Dominan serat daging asli dengan sedikit tepung (20%) dan bumbu 5%. Tekstur padat, kenyal alami, dengan cita rasa gurih daging premium.',
            ],
            'ekonomis' => [
                'name' => 'Racikan Ekonomis',
                'meat_ratio' => 1.0000,
                'flour_ratio' => 2.0000,
                'spice_ratio' => 0.1200,
                'is_simulation' => false,
                'description' => 'Rasio ekonomis 1:2 antara daging dan tepung (200%) dengan takaran bumbu 12% agar tetap gurih. Menghasilkan butiran bakso paling banyak dengan modal hemat—cocok untuk jualan keliling maupun hajatan. Catatan: ini batas maksimal tepung agar tekstur tetap bakso, bukan cilok.',
            ],
        ];
    }
}
