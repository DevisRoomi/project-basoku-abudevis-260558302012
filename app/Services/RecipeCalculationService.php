<?php

namespace App\Services;

use App\Models\Material;
use App\Models\RecipeFormula;
use Illuminate\Support\Collection;

class RecipeCalculationService
{
    /** @var list<string> */
    public const VALID_FLOUR_KEYS = ['tapioka', 'probakso', 'sagu', 'terigu'];

    /** @var list<string> */
    public const VALID_BLEND_RATIOS = ['1:1', '2:1', '1:2', '3:1'];

    /**
     * Normalisasi input numerik mentah (mendukung kosong/null/koma tanpa TypeError Livewire).
     */
    public function parseNumericInput(mixed $value, float $default): float
    {
        if ($value === null || $value === '') {
            return $default;
        }

        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : $default;
        }

        $cleaned = str_replace([' ', ','], ['', '.'], trim((string) $value));
        if ($cleaned === '' || ! is_numeric($cleaned)) {
            return $default;
        }

        $parsed = (float) $cleaned;

        return is_finite($parsed) ? $parsed : $default;
    }

    /**
     * Hitung rasio bumbu dinamis untuk mode Kustom Bebas mengikuti kurva resmi kios:
     * 10%-20% tepung -> 5% bumbu; 100% tepung -> 8% bumbu; 200% -> 12%; 350% -> 18%; 450% -> 22%.
     */
    public function computeCustomSpiceRatio(float $flourRatio): float
    {
        return max(0.05, round(0.04 + (0.04 * max(0.0, $flourRatio)), 4));
    }

    /**
     * Pasangan angka bagian perbandingan campuran 2 tepung (tanpa persen).
     *
     * @return array{0: int, 1: int}
     */
    public function blendRatioParts(string $ratio): array
    {
        return match ($ratio) {
            '2:1' => [2, 1],
            '1:2' => [1, 2],
            '3:1' => [3, 1],
            default => [1, 1],
        };
    }

    /**
     * Label singkat nama varian tepung untuk tampilan struk & pesan WhatsApp.
     */
    public function flourDisplayLabel(string $flourKey): string
    {
        return match ($flourKey) {
            'probakso' => 'ProBakso',
            'sagu' => 'Sagu',
            'terigu' => 'Terigu',
            default => 'Tapioka',
        };
    }

    /**
     * Deteksi kunci varian tepung utama kalkulator dari nama bahan katalog.
     */
    public function detectFlourTypeFromName(string $name): ?string
    {
        $lower = strtolower($name);

        return match (true) {
            str_contains($lower, 'probakso') => 'probakso',
            str_contains($lower, 'sagu') => 'sagu',
            str_contains($lower, 'terigu') => 'terigu',
            str_contains($lower, 'tapioka') => 'tapioka',
            default => null,
        };
    }

    /**
     * Cari rasio bagian campuran terdekat (1:1, 2:1, 1:2, 3:1) dari dua bobot tepung.
     */
    public function inferClosestBlendRatio(float $primaryGrams, float $secondaryGrams): string
    {
        $total = $primaryGrams + $secondaryGrams;
        if ($total <= 0.0) {
            return '1:1';
        }

        $primaryShare = $primaryGrams / $total;
        $candidates = [
            '1:2' => 1.0 / 3.0,
            '1:1' => 0.5,
            '2:1' => 2.0 / 3.0,
            '3:1' => 0.75,
        ];

        $bestKey = '1:1';
        $bestDiff = INF;
        foreach ($candidates as $ratioKey => $targetShare) {
            $diff = abs($primaryShare - $targetShare);
            if ($diff < $bestDiff) {
                $bestDiff = $diff;
                $bestKey = $ratioKey;
            }
        }

        return $bestKey;
    }

    /**
     * Pembulatan tunai pasar ramah untuk bahan curah (kelipatan Rp 500, minimal Rp 500, bebas glitch IEEE-754).
     */
    public function roundMarketCash(float $amount): float
    {
        $rounded = round($amount, 4);
        if ($rounded <= 0.0) {
            return 0.0;
        }

        return (float) max(500.0, ceil(round($rounded / 500.0, 6)) * 500.0);
    }

    /**
     * Resolve daftar bumbu & pengikat inti dari database (atau fallback 7 bumbu jika tabel kosong).
     *
     * @param  Collection<int, Material>  $allMaterials
     * @return list<array{slug: string, material: ?Material, material_id: ?int, name: string, selling_mode: string, dose_per_kg: float, pkg_weight: float, pkg_price: float, pkg_unit: string, price_per_gram: float, is_available: bool}>
     */
    public function resolveCoreSeasoningSpecs(Collection $allMaterials, bool $hasCatalogRecords): array
    {
        $specs = [];

        if ($hasCatalogRecords) {
            $coreMaterials = RecipeFormula::orderedCoreSeasonings($allMaterials);

            foreach ($coreMaterials as $mat) {
                $fallbackCoreWeight = $mat->isUnitBased() ? 1.0 : 100.0;
                $specs[] = [
                    'slug' => (string) $mat->slug,
                    'material' => $mat,
                    'material_id' => $mat->id,
                    'name' => (string) $mat->name,
                    'selling_mode' => (string) ($mat->selling_mode ?? 'kemasan'),
                    'dose_per_kg' => $mat->effectiveCoreDosePerKg(),
                    'pkg_weight' => $mat->effectivePackageWeight($fallbackCoreWeight),
                    'pkg_price' => $mat->effectivePackagePrice($fallbackCoreWeight),
                    'pkg_unit' => $mat->effectivePackageUnit(),
                    'price_per_gram' => $mat->effectivePricePerGram(),
                    'is_available' => (bool) $mat->is_available,
                ];
            }

            return $specs;
        }

        foreach (RecipeFormula::fallbackCoreSeasonings() as $fb) {
            $specs[] = [
                'slug' => $fb['slug'],
                'material' => null,
                'material_id' => null,
                'name' => $fb['name'],
                'selling_mode' => $fb['selling_mode'],
                'dose_per_kg' => $fb['dose_per_kg'],
                'pkg_weight' => $fb['package_weight'],
                'pkg_price' => $fb['package_price'],
                'pkg_unit' => $fb['unit'],
                'price_per_gram' => $fb['price_per_gram'],
                'is_available' => true,
            ];
        }

        return $specs;
    }

    /**
     * Hitung satu baris breakdown tepung (mendukung mode curah maupun kemasan utuh).
     *
     * @return array<string, mixed>
     */
    public function buildFlourBreakdownItem(string $flourKey, ?Material $flourMaterial, float $gramsNeeded): array
    {
        $fallbackWeight = in_array($flourKey, ['probakso', 'sagu'], true) ? 250.0 : 500.0;
        $fallbackPricePerGram = match ($flourKey) {
            'probakso' => 40.0,
            'sagu' => 24.0,
            'terigu' => 12.0,
            default => 18.0,
        };
        $fallbackPkgPrice = match ($flourKey) {
            'probakso' => 10000.0,
            'sagu' => 6000.0,
            'terigu' => 6000.0,
            default => 9000.0,
        };

        $pricePerGram = $flourMaterial ? $flourMaterial->effectivePricePerGram() : $fallbackPricePerGram;
        $isLoose = $flourMaterial ? $flourMaterial->isLoose() : false;
        $pkgWeight = $flourMaterial ? $flourMaterial->effectivePackageWeight($fallbackWeight) : $fallbackWeight;
        $pkgPrice = $flourMaterial ? $flourMaterial->effectivePackagePrice($fallbackWeight) : $fallbackPkgPrice;
        $pkgUnit = $flourMaterial ? $flourMaterial->effectivePackageUnit() : 'Pack';

        $propCost = round($gramsNeeded * $pricePerGram, 2);
        $packs = 0;

        if ($gramsNeeded <= 0.0) {
            $marketCost = 0.0;
            $excessGrams = 0;
            $packageInfo = 'Tanpa tepung (0g)';
            $note = 'Formula tanpa campuran tepung';
        } elseif ($isLoose) {
            $marketCost = $this->roundMarketCash($propCost);
            $excessGrams = 0;
            $packageInfo = 'Timbang pas los';
            $note = 'Timbang pas los pasar (bulat Rp 500)';
        } else {
            $packs = (int) max(1, ceil(round($gramsNeeded / $pkgWeight, 6)));
            $marketCost = round($packs * $pkgPrice, 2);
            $excessGrams = max(0, (int) round(($packs * $pkgWeight) - $gramsNeeded));
            $packageInfo = "{$packs} {$pkgUnit} (@".number_format($pkgWeight).'g)';
            $note = "Beli {$packs} {$pkgUnit} @".number_format($pkgWeight).'g'.($excessGrams > 0 ? " (sisa {$excessGrams}g disimpan)" : '');
        }

        return [
            'material_id' => $flourMaterial?->id,
            'name' => $flourMaterial?->name ?? 'Tepung '.ucfirst($flourKey),
            'weight' => $gramsNeeded,
            'unit' => 'gram',
            'price_per_gram' => $pricePerGram,
            'cost' => $propCost,
            'proportional_cost' => $propCost,
            'market_cost' => $marketCost,
            'package_info' => $packageInfo,
            'excess_grams' => $excessGrams,
            'note' => $note,
            'is_meat' => false,
            'own_meat' => false,
            'is_flour_core' => true,
            'flour_key' => $flourKey,
            'is_packaged_core' => ! $isLoose && $packs > 0,
            'packs_needed' => $packs,
            'package_unit' => $pkgUnit,
            'package_price' => $pkgPrice,
            'package_weight' => $pkgWeight,
            'is_loose' => $isLoose,
        ];
    }

    /**
     * Simulasi biaya pasar satu tepung untuk binary search Mode Anggaran (identik dengan buildFlourBreakdownItem).
     */
    public function simulateFlourMarketCost(string $flourKey, ?Material $flourMaterial, float $gramsNeeded): float
    {
        if ($gramsNeeded <= 0.0) {
            return 0.0;
        }

        $fallbackWeight = in_array($flourKey, ['probakso', 'sagu'], true) ? 250.0 : 500.0;
        $fallbackPricePerGram = match ($flourKey) {
            'probakso' => 40.0,
            'sagu' => 24.0,
            'terigu' => 12.0,
            default => 18.0,
        };
        $fallbackPkgPrice = match ($flourKey) {
            'probakso' => 10000.0,
            'sagu' => 6000.0,
            'terigu' => 6000.0,
            default => 9000.0,
        };

        $isLoose = $flourMaterial ? $flourMaterial->isLoose() : false;
        if ($isLoose) {
            $pricePerGram = $flourMaterial ? $flourMaterial->effectivePricePerGram() : $fallbackPricePerGram;

            return $this->roundMarketCash(round($gramsNeeded * $pricePerGram, 2));
        }

        $pkgWeight = $flourMaterial ? $flourMaterial->effectivePackageWeight($fallbackWeight) : $fallbackWeight;
        $pkgPrice = $flourMaterial ? $flourMaterial->effectivePackagePrice($fallbackWeight) : $fallbackPkgPrice;

        return round((int) max(1, ceil(round($gramsNeeded / $pkgWeight, 6))) * $pkgPrice, 2);
    }

    /**
     * Hitung satu baris breakdown bumbu/pengikat inti (mendukung mode curah, kemasan, maupun satuan).
     *
     * @param  array{slug: string, material: ?Material, material_id: ?int, name: string, selling_mode: string, dose_per_kg: float, pkg_weight: float, pkg_price: float, pkg_unit: string, price_per_gram: float, is_available: bool}  $spec
     * @return array<string, mixed>|null
     */
    public function buildCoreSeasoningBreakdownItem(array $spec, int $weightGrams, float $spiceScale): ?array
    {
        $dosePerKg = (float) $spec['dose_per_kg'];
        if ($weightGrams <= 0 || $spiceScale <= 0.0 || $dosePerKg <= 0.0) {
            return null;
        }

        $meatKg = $weightGrams / 1000.0;
        $sellingMode = (string) $spec['selling_mode'];

        if ($sellingMode === 'satuan') {
            $qty = max(1, (int) ceil(round($dosePerKg * $meatKg * $spiceScale, 6)));
            $cost = round($qty * $spec['pkg_price'], 2);

            return [
                'material_id' => $spec['material_id'],
                'name' => $spec['name'],
                'weight' => round($qty * $spec['pkg_weight'], 2),
                'qty' => $qty,
                'unit' => $spec['pkg_unit'],
                'unit_price' => $spec['pkg_price'],
                'price_per_gram' => $spec['price_per_gram'],
                'cost' => $cost,
                'proportional_cost' => $cost,
                'market_cost' => $cost,
                'package_info' => "{$qty} {$spec['pkg_unit']} (@".number_format($spec['pkg_weight']).'g)',
                'excess_grams' => 0,
                'note' => "Racikan umum: {$qty} {$spec['pkg_unit']}",
                'is_meat' => false,
                'own_meat' => false,
                'is_core_seasoning' => true,
                'core_spice_slug' => $spec['slug'],
            ];
        }

        $gramsNeeded = round($dosePerKg * $meatKg * $spiceScale, 4);
        if ($gramsNeeded <= 0.0) {
            return null;
        }

        $propCost = round($gramsNeeded * $spec['price_per_gram'], 2);

        if ($sellingMode === 'curah') {
            $marketCost = $this->roundMarketCash($propCost);

            return [
                'material_id' => $spec['material_id'],
                'name' => $spec['name'],
                'weight' => $gramsNeeded,
                'unit' => 'gram',
                'price_per_gram' => $spec['price_per_gram'],
                'cost' => $propCost,
                'proportional_cost' => $propCost,
                'market_cost' => $marketCost,
                'package_info' => 'Timbang pas los',
                'excess_grams' => 0,
                'note' => 'Timbang pas los pasar (bulat Rp 500)',
                'is_meat' => false,
                'own_meat' => false,
                'is_core_seasoning' => true,
                'core_spice_slug' => $spec['slug'],
                'is_packaged_core' => false,
                'packs_needed' => 0,
                'package_unit' => $spec['pkg_unit'],
                'package_price' => $spec['pkg_price'],
            ];
        }

        $packs = max(1, (int) ceil(round($gramsNeeded / $spec['pkg_weight'], 6)));
        $marketCost = round($packs * $spec['pkg_price'], 2);
        $excess = max(0, (int) round(($packs * $spec['pkg_weight']) - $gramsNeeded));

        return [
            'material_id' => $spec['material_id'],
            'name' => $spec['name'],
            'weight' => $gramsNeeded,
            'unit' => 'gram',
            'price_per_gram' => $spec['price_per_gram'],
            'cost' => $propCost,
            'proportional_cost' => $propCost,
            'market_cost' => $marketCost,
            'package_info' => "{$packs} {$spec['pkg_unit']} (@".number_format($spec['pkg_weight']).'g)',
            'excess_grams' => $excess,
            'note' => "Beli {$packs} {$spec['pkg_unit']} @".number_format($spec['pkg_weight']).'g',
            'is_meat' => false,
            'own_meat' => false,
            'is_core_seasoning' => true,
            'core_spice_slug' => $spec['slug'],
            'is_packaged_core' => true,
            'packs_needed' => $packs,
            'package_unit' => $spec['pkg_unit'],
            'package_price' => $spec['pkg_price'],
        ];
    }

    /**
     * Simulasi biaya pasar satu bumbu inti untuk binary search Mode Anggaran.
     *
     * @param  array{slug: string, material: ?Material, material_id: ?int, name: string, selling_mode: string, dose_per_kg: float, pkg_weight: float, pkg_price: float, pkg_unit: string, price_per_gram: float, is_available: bool}  $spec
     */
    public function simulateCoreSeasoningMarketCost(array $spec, int $weightGrams, float $spiceScale): float
    {
        $dosePerKg = (float) $spec['dose_per_kg'];
        if ($weightGrams <= 0 || $spiceScale <= 0.0 || $dosePerKg <= 0.0) {
            return 0.0;
        }

        $meatKg = $weightGrams / 1000.0;
        $sellingMode = (string) $spec['selling_mode'];

        if ($sellingMode === 'satuan') {
            $qty = max(1, (int) ceil(round($dosePerKg * $meatKg * $spiceScale, 6)));

            return round($qty * $spec['pkg_price'], 2);
        }

        $gramsNeeded = round($dosePerKg * $meatKg * $spiceScale, 4);
        if ($gramsNeeded <= 0.0) {
            return 0.0;
        }

        if ($sellingMode === 'curah') {
            return $this->roundMarketCash(round($gramsNeeded * $spec['price_per_gram'], 2));
        }

        $packs = max(1, (int) ceil(round($gramsNeeded / $spec['pkg_weight'], 6)));

        return round($packs * $spec['pkg_price'], 2);
    }

    /**
     * Susun data pratinjau live seluruh bumbu inti (aktif maupun di-skip) untuk chip toggle Step 6.
     *
     * @param  list<array{slug: string, material: ?Material, material_id: ?int, name: string, selling_mode: string, dose_per_kg: float, pkg_weight: float, pkg_price: float, pkg_unit: string, price_per_gram: float, is_available: bool}>  $specs
     * @param  array<string, int>  $skippedLookup
     * @return list<array{slug: string, name: string, is_skipped: bool, is_available: bool, amount_label: string, market_cost: float}>
     */
    public function buildCoreSpicePreview(array $specs, array $skippedLookup, int $weightGrams, float $spiceScale): array
    {
        $preview = [];

        foreach ($specs as $spec) {
            $isSkipped = isset($skippedLookup[$spec['slug']]);
            $line = $this->buildCoreSeasoningBreakdownItem($spec, $weightGrams, $spiceScale);

            if ($line === null) {
                $amountLabel = '0';
                $marketCost = 0.0;
            } elseif (isset($line['qty'])) {
                $amountLabel = $line['qty'].' '.$line['unit'];
                $marketCost = (float) $line['market_cost'];
            } else {
                $g = (float) $line['weight'];
                $amountLabel = ((float) ((int) $g) === $g ? number_format($g, 0, ',', '.') : number_format($g, 1, ',', '.')).'g';
                $marketCost = (float) $line['market_cost'];
            }

            $preview[] = [
                'slug' => $spec['slug'],
                'name' => $spec['name'],
                'is_skipped' => $isSkipped,
                'is_available' => (bool) $spec['is_available'],
                'amount_label' => $amountLabel,
                'market_cost' => $marketCost,
            ];
        }

        return $preview;
    }

    /**
     * Susun item rincian bahan tambahan/pelengkap (atau belanja eceran mode Beli Bahan Saja).
     *
     * @param  array<int|string, mixed>  $extraItems
     * @param  Collection<int, Material>  $materialsPool
     * @return list<array<string, mixed>>
     */
    public function buildExtraBreakdownItems(array $extraItems, Collection $materialsPool, string $startType): array
    {
        $activeExtraIds = array_keys(array_filter($extraItems, fn ($q): bool => (int) $q > 0));
        if (empty($activeExtraIds)) {
            return [];
        }

        $extraMaterials = $materialsPool
            ->whereIn('id', $activeExtraIds)
            ->where('is_available', true)
            ->keyBy('id');

        $items = [];
        foreach ($extraItems as $extraId => $qty) {
            $id = (int) $extraId;
            $safeQty = min(100, max(0, (int) $qty));
            if ($safeQty > 0 && isset($extraMaterials[$id])) {
                $mat = $extraMaterials[$id];
                $pkgWeight = $mat->effectivePackageWeight(1.0);
                $pkgPrice = $mat->effectivePackagePrice();
                $pkgUnit = $mat->effectivePackageUnit();
                $cost = round($safeQty * $pkgPrice, 2);

                $items[] = [
                    'material_id' => $mat->id,
                    'name' => $mat->name,
                    'weight' => round($safeQty * $pkgWeight, 2),
                    'qty' => $safeQty,
                    'unit' => $pkgUnit,
                    'unit_price' => $pkgPrice,
                    'price_per_gram' => $mat->effectivePricePerGram(),
                    'cost' => $cost,
                    'proportional_cost' => $cost,
                    'market_cost' => $cost,
                    'package_info' => "{$safeQty} {$pkgUnit} (@".number_format($pkgWeight).'g)',
                    'excess_grams' => 0,
                    'note' => $startType === 'ingredients_only' ? "Belanja Kios: {$safeQty} {$pkgUnit}" : "Bahan Pelengkap: {$safeQty} {$pkgUnit}",
                    'is_meat' => false,
                    'own_meat' => false,
                    'is_extra' => true,
                ];
            }
        }

        return $items;
    }

    /**
     * Jalankan kalkulasi penuh (normalisasi input, resolusi formula/bahan, binary search Mode Anggaran,
     * breakdown 2 estimasi biaya pasar vs proporsional) secara stateless.
     *
     * @param  array{
     *     calculationMode: string,
     *     budget: int|float|string|null,
     *     startType: string,
     *     meatType: string,
     *     meatWeight: int|string|null,
     *     flourMode: string,
     *     flourType: string,
     *     secondaryFlourType: string,
     *     flourBlendRatio: string,
     *     preference: string,
     *     customFlourRatio: int|string|null,
     *     useGrinding: bool,
     *     skippedCoreSpices: array<int, mixed>,
     *     extraItems: array<int|string, mixed>
     * }  $input
     * @param  Collection<int, Material>  $allMaterials
     * @return array<string, mixed>
     */
    public function calculate(array $input, Collection $allMaterials, ?RecipeFormula $formula, float $grindingRate): array
    {
        // 0. Normalisasi & whitelist seluruh mode/enum agar kebal manipulasi state client
        $calculationMode = in_array($input['calculationMode'], ['weight', 'budget'], true)
            ? $input['calculationMode']
            : 'weight';
        $startType = in_array($input['startType'], ['start_from_zero', 'own_meat', 'ingredients_only'], true)
            ? $input['startType']
            : 'start_from_zero';
        if ($startType !== 'start_from_zero') {
            $calculationMode = 'weight';
        }
        $meatType = in_array($input['meatType'], ['sapi', 'ayam'], true) ? $input['meatType'] : 'sapi';
        $flourMode = in_array($input['flourMode'], ['blend', 'single'], true) ? $input['flourMode'] : 'blend';
        $flourType = in_array($input['flourType'], self::VALID_FLOUR_KEYS, true) ? $input['flourType'] : 'tapioka';
        $secondaryFlourType = in_array($input['secondaryFlourType'], self::VALID_FLOUR_KEYS, true) ? $input['secondaryFlourType'] : 'sagu';
        if ($flourMode === 'blend' && $flourType === $secondaryFlourType) {
            $secondaryFlourType = $flourType === 'sagu' ? 'tapioka' : 'sagu';
        }
        $flourBlendRatio = in_array($input['flourBlendRatio'], self::VALID_BLEND_RATIOS, true)
            ? $input['flourBlendRatio']
            : '1:1';
        $preference = in_array($input['preference'], ['enak', 'seimbang', 'ekonomis', 'kustom'], true)
            ? $input['preference']
            : 'kustom';

        $meatWeight = $input['meatWeight'];
        $customFlourRatio = $input['customFlourRatio'];
        $useGrinding = (bool) $input['useGrinding'];

        // 1. Resolusi formula rasio per-1 bagian daging
        if ($preference === 'kustom') {
            $effectiveCustomRatio = max(10, min(450, (int) round($this->parseNumericInput($customFlourRatio, 20.0))));
            if ($customFlourRatio !== null && $customFlourRatio !== '') {
                $customFlourRatio = $effectiveCustomRatio;
            }
            $meatRatio = 1.0;
            $flourRatio = (float) ($effectiveCustomRatio / 100.0);
            $spiceRatio = $this->computeCustomSpiceRatio($flourRatio);
            $isSimulation = true;
            $formulaName = 'Racikan Kustom ('.$effectiveCustomRatio.'% Tepung)';
        } else {
            $defaultFormulas = RecipeFormula::defaultFormulas();
            $fallback = $defaultFormulas[$preference] ?? $defaultFormulas['seimbang'];
            $rawMeatRatio = (float) ($formula?->meat_ratio ?? $fallback['meat_ratio']);
            $rawFlourRatio = (float) ($formula?->flour_ratio ?? $fallback['flour_ratio']);
            $rawSpiceRatio = (float) ($formula?->spice_ratio ?? $fallback['spice_ratio']);

            $meatRatio = 1.0;
            $flourRatio = RecipeFormula::normalizedFlourRatio($rawMeatRatio, $rawFlourRatio);
            $spiceRatio = RecipeFormula::normalizedSpiceRatio($rawMeatRatio, $rawSpiceRatio);
            $isSimulation = (bool) ($formula ? $formula->is_simulation : $fallback['is_simulation']);
            $formulaName = (string) ($formula?->name ?? $fallback['name']);
        }

        $spiceScale = RecipeFormula::spiceScaleFactor($spiceRatio);
        $hasCatalogRecords = $allMaterials->isNotEmpty();

        $findMaterial = fn (string $slug, string $keyword): ?Material => $allMaterials->firstWhere('slug', $slug)
            ?? $allMaterials->first(
                fn (Material $m): bool => str_contains(strtolower($m->name), strtolower($keyword))
            );

        $beefMaterial = $findMaterial('daging-sapi', 'Daging Sapi');
        $chickenMaterial = $findMaterial('daging-ayam', 'Daging Ayam');
        $tapiokaMaterial = $findMaterial('tepung-tapioka', 'Tapioka');
        $probaksoMaterial = $findMaterial('tepung-probakso', 'ProBakso');
        $saguMaterial = $findMaterial('tepung-sagu', 'Sagu');
        $teriguMaterial = $findMaterial('tepung-terigu', 'Terigu');
        $garlicMaterial = $findMaterial('bawang-putih-kupas', 'Bawang Putih');
        $saltMaterial = $findMaterial('garam-kasar', 'Garam');

        $flourMaterialsMap = [
            'tapioka' => $tapiokaMaterial,
            'probakso' => $probaksoMaterial,
            'sagu' => $saguMaterial,
            'terigu' => $teriguMaterial,
        ];

        $coreSeasoningSpecs = $this->resolveCoreSeasoningSpecs($allMaterials, $hasCatalogRecords);
        $validCoreSlugs = array_column($coreSeasoningSpecs, 'slug');
        $skippedCoreSpices = array_values(array_intersect(
            array_values(array_unique(array_map('strval', $input['skippedCoreSpices']))),
            $validCoreSlugs
        ));
        $skippedLookup = array_flip($skippedCoreSpices);

        // Bersihkan extraItems dari bahan yang habis/terhapus
        $extraItems = $input['extraItems'];
        if (! empty($extraItems) && $hasCatalogRecords) {
            $validLookup = array_flip($allMaterials->where('is_available', true)->pluck('id')->all());
            $cleanedExtras = [];
            foreach ($extraItems as $extraId => $qty) {
                $id = (int) $extraId;
                $safeQty = min(100, max(0, (int) $qty));
                if ($safeQty > 0 && isset($validLookup[$id])) {
                    $cleanedExtras[$id] = $safeQty;
                }
            }
            $extraItems = $cleanedExtras;
        }

        $isAvailable = fn (?Material $mat): bool => $mat ? (bool) $mat->is_available : ! $hasCatalogRecords;

        $catalogPrices = [
            'beef_per_kg' => $beefMaterial ? round($beefMaterial->effectivePricePerGram() * 1000.0, 2) : 140000.0,
            'beef_available' => $isAvailable($beefMaterial),
            'chicken_per_kg' => $chickenMaterial ? round($chickenMaterial->effectivePricePerGram() * 1000.0, 2) : 40000.0,
            'chicken_available' => $isAvailable($chickenMaterial),
            'tapioka_weight' => $tapiokaMaterial ? $tapiokaMaterial->effectivePackageWeight(500.0) : 500.0,
            'tapioka_price' => $tapiokaMaterial ? $tapiokaMaterial->effectivePackagePrice(500.0) : 9000.0,
            'tapioka_unit' => $tapiokaMaterial ? $tapiokaMaterial->effectivePackageUnit() : 'Pack',
            'tapioka_available' => $isAvailable($tapiokaMaterial),
            'probakso_weight' => $probaksoMaterial ? $probaksoMaterial->effectivePackageWeight(250.0) : 250.0,
            'probakso_price' => $probaksoMaterial ? $probaksoMaterial->effectivePackagePrice(250.0) : 10000.0,
            'probakso_unit' => $probaksoMaterial ? $probaksoMaterial->effectivePackageUnit() : 'Pack',
            'probakso_available' => $isAvailable($probaksoMaterial),
            'sagu_weight' => $saguMaterial ? $saguMaterial->effectivePackageWeight(250.0) : 250.0,
            'sagu_price' => $saguMaterial ? $saguMaterial->effectivePackagePrice(250.0) : 6000.0,
            'sagu_unit' => $saguMaterial ? $saguMaterial->effectivePackageUnit() : 'Pack',
            'sagu_available' => $isAvailable($saguMaterial),
            'terigu_weight' => $teriguMaterial ? $teriguMaterial->effectivePackageWeight(500.0) : 500.0,
            'terigu_price' => $teriguMaterial ? $teriguMaterial->effectivePackagePrice(500.0) : 6000.0,
            'terigu_unit' => $teriguMaterial ? $teriguMaterial->effectivePackageUnit() : 'Pack',
            'terigu_available' => $isAvailable($teriguMaterial),
            'garlic_weight' => $garlicMaterial ? $garlicMaterial->effectivePackageWeight(100.0) : 100.0,
            'garlic_price' => $garlicMaterial ? $garlicMaterial->effectivePackagePrice(100.0) : 4000.0,
            'garlic_available' => $isAvailable($garlicMaterial),
            'salt_weight' => $saltMaterial ? $saltMaterial->effectivePackageWeight(250.0) : 250.0,
            'salt_price' => $saltMaterial ? $saltMaterial->effectivePackagePrice(250.0) : 1500.0,
            'salt_available' => $isAvailable($saltMaterial),
        ];

        $meatMaterial = $meatType === 'sapi' ? $beefMaterial : $chickenMaterial;
        $primaryFlourMaterial = $flourMaterialsMap[$flourType] ?? $tapiokaMaterial;
        $secondaryFlourMaterial = $flourMaterialsMap[$secondaryFlourType] ?? $saguMaterial;
        $isBlendFlour = $flourMode === 'blend' && $flourType !== $secondaryFlourType;
        [$blendPart1, $blendPart2] = $this->blendRatioParts($flourBlendRatio);

        // Validasi ketersediaan stok bahan inti
        $availabilityError = null;
        $needsMeat = $startType === 'start_from_zero';
        $needsSelectedFlour = $startType !== 'ingredients_only' && $flourRatio > 0;
        $needsSeasonings = $startType !== 'ingredients_only' && $spiceScale > 0;

        if ($needsMeat && $hasCatalogRecords && (! $meatMaterial || ! $meatMaterial->is_available)) {
            $meatLabel = $meatMaterial?->name ?? ($meatType === 'sapi' ? 'Daging Sapi' : 'Daging Ayam');
            $availabilityError = "Stok {$meatLabel} sedang habis di kios hari ini. Pilih jenis daging lain atau mode Bawa Daging Sendiri.";
        } elseif ($needsSelectedFlour && $hasCatalogRecords && (! $primaryFlourMaterial || ! $primaryFlourMaterial->is_available)) {
            $flourLabel = $primaryFlourMaterial?->name ?? ('Tepung '.ucfirst($flourType));
            $availabilityError = "Stok {$flourLabel} sedang habis di kios hari ini. Silakan pilih varian tepung lain.";
        } elseif ($needsSelectedFlour && $isBlendFlour && $hasCatalogRecords && (! $secondaryFlourMaterial || ! $secondaryFlourMaterial->is_available)) {
            $secLabel = $secondaryFlourMaterial?->name ?? ('Tepung '.ucfirst($secondaryFlourType));
            $availabilityError = "Stok {$secLabel} sedang habis di kios hari ini. Silakan ganti tepung kedua atau beralih ke mode 1 Jenis Tepung.";
        } elseif ($needsSeasonings && $hasCatalogRecords) {
            foreach ($coreSeasoningSpecs as $spec) {
                if (! isset($skippedLookup[$spec['slug']]) && ! $spec['is_available']) {
                    $availabilityError = "Stok {$spec['name']} sedang habis di kios hari ini. Klik tombol skip pada daftar bumbu racikan jika tetap ingin memesan tanpa bahan tersebut.";
                    break;
                }
            }
        }

        $meatPricePerGram = $meatMaterial ? $meatMaterial->effectivePricePerGram() : ($meatType === 'sapi' ? 140.0 : 40.0);

        $baseState = [
            'calculationMode' => $calculationMode,
            'startType' => $startType,
            'meatType' => $meatType,
            'meatWeight' => $meatWeight,
            'flourMode' => $flourMode,
            'flourType' => $flourType,
            'secondaryFlourType' => $secondaryFlourType,
            'flourBlendRatio' => $flourBlendRatio,
            'preference' => $preference,
            'customFlourRatio' => $customFlourRatio,
            'useGrinding' => $useGrinding,
            'skippedCoreSpices' => $skippedCoreSpices,
            'extraItems' => $extraItems,
            'isSimulation' => $isSimulation,
            'formulaName' => $formulaName,
            'catalogPrices' => $catalogPrices,
            'availabilityError' => $availabilityError,
            'budgetError' => null,
            'coreSpicePreview' => [],
            'flourBlendPreview' => [],
            'breakdown' => [],
            'totalProportionalCost' => 0.0,
            'totalMarketCost' => 0.0,
        ];

        // Mode Beli Bahan Saja
        if ($startType === 'ingredients_only') {
            $items = $this->buildExtraBreakdownItems($extraItems, $allMaterials, $startType);

            return array_merge($baseState, [
                'useGrinding' => false,
                'meatWeight' => 0,
                'breakdown' => $items,
                'totalProportionalCost' => round((float) array_sum(array_column($items, 'proportional_cost')), 2),
                'totalMarketCost' => round((float) array_sum(array_column($items, 'market_cost')), 2),
            ]);
        }

        $extraPreviewItems = $this->buildExtraBreakdownItems($extraItems, $allMaterials, $startType);
        $extraItemsCost = (float) array_sum(array_column($extraPreviewItems, 'market_cost'));
        $isOwnMeat = $startType === 'own_meat';

        $activeSeasoningSpecs = array_values(array_filter(
            $coreSeasoningSpecs,
            fn (array $spec): bool => ! isset($skippedLookup[$spec['slug']])
        ));

        $simulateCoreMarketCost = function (int $candidateWeight) use (
            $isOwnMeat,
            $meatRatio,
            $flourRatio,
            $spiceScale,
            $meatPricePerGram,
            $isBlendFlour,
            $blendPart1,
            $blendPart2,
            $flourType,
            $secondaryFlourType,
            $primaryFlourMaterial,
            $secondaryFlourMaterial,
            $activeSeasoningSpecs,
            $useGrinding,
            $grindingRate,
        ): float {
            $mNeeded = round($candidateWeight * $meatRatio, 4);
            $fNeeded = (float) round($candidateWeight * $flourRatio);

            $mCost = $isOwnMeat ? 0.0 : round($mNeeded * $meatPricePerGram, 2);

            if ($fNeeded <= 0.0) {
                $fCost = 0.0;
            } elseif ($isBlendFlour) {
                $primaryGrams = (float) round($fNeeded * ($blendPart1 / ($blendPart1 + $blendPart2)));
                $secondaryGrams = max(0.0, $fNeeded - $primaryGrams);
                $fCost = $this->simulateFlourMarketCost($flourType, $primaryFlourMaterial, $primaryGrams)
                    + $this->simulateFlourMarketCost($secondaryFlourType, $secondaryFlourMaterial, $secondaryGrams);
            } else {
                $fCost = $this->simulateFlourMarketCost($flourType, $primaryFlourMaterial, $fNeeded);
            }

            $seasoningCost = 0.0;
            foreach ($activeSeasoningSpecs as $spec) {
                $seasoningCost += $this->simulateCoreSeasoningMarketCost($spec, $candidateWeight, $spiceScale);
            }

            $gFee = $useGrinding ? round(($candidateWeight / 1000.0) * $grindingRate, 2) : 0.0;

            return round($mCost + $fCost + $seasoningCost + $gFee, 2);
        };

        // Mode Anggaran (Binary search berbasis total belanja kemasan pasar riil)
        if ($calculationMode === 'budget') {
            $minCoreMarketCost = $simulateCoreMarketCost(500);
            if ($minCoreMarketCost <= 0.0 && $extraItemsCost <= 0.0) {
                return array_merge($baseState, [
                    'budgetError' => 'Konfigurasi harga atau rasio bahan bernilai nol sehingga target anggaran tidak dapat dihitung.',
                    'coreSpicePreview' => $this->buildCoreSpicePreview($coreSeasoningSpecs, $skippedLookup, 500, $spiceScale),
                ]);
            }

            $budgetValue = max(0.0, min(1000000000.0, $this->parseNumericInput($input['budget'], 0.0)));
            $minBudget = round($minCoreMarketCost + $extraItemsCost, 2);
            $availableForCore = round($budgetValue - $extraItemsCost, 2);

            if ($budgetValue < $minBudget || $availableForCore < $minCoreMarketCost) {
                return array_merge($baseState, [
                    'budgetError' => 'Anggaran Anda belum mencukupi. Minimal butuh Rp '.number_format($minBudget, 0, ',', '.').' untuk belanja kemasan pasar racikan standar 500 gram.',
                    'coreSpicePreview' => $this->buildCoreSpicePreview($coreSeasoningSpecs, $skippedLookup, 500, $spiceScale),
                ]);
            }

            $lo = 500;
            $hi = 50000;
            $bestWeight = 500;
            while ($lo <= $hi) {
                $mid = intdiv($lo + $hi, 2);
                if ($simulateCoreMarketCost($mid) <= $availableForCore) {
                    $bestWeight = $mid;
                    $lo = $mid + 1;
                } else {
                    $hi = $mid - 1;
                }
            }

            $meatWeight = $bestWeight;
        }

        $parsedWeight = $this->parseNumericInput($meatWeight, 500.0);
        $weight = (int) min(50000.0, max(500.0, round($parsedWeight)));
        if ($meatWeight !== null && $meatWeight !== '') {
            $meatWeight = $weight;
        }

        $meatNeeded = round($weight * $meatRatio, 4);
        $flourNeeded = (float) round($weight * $flourRatio);

        $meatPropCost = round($meatNeeded * $meatPricePerGram, 2);
        $meatMarketCost = $isOwnMeat ? 0.0 : $meatPropCost;

        $items = [];

        // 1. Daging Utama (+ recipe_meta v2 untuk pemulihan akurat SavedRecipe)
        $items[] = [
            'material_id' => $meatMaterial?->id,
            'name' => $meatMaterial?->name ?? ($meatType === 'sapi' ? 'Daging Sapi' : 'Daging Ayam'),
            'weight' => $meatNeeded,
            'unit' => 'gram',
            'price_per_gram' => $meatPricePerGram,
            'cost' => $isOwnMeat ? 0.0 : $meatPropCost,
            'proportional_cost' => $isOwnMeat ? 0.0 : $meatPropCost,
            'market_cost' => $meatMarketCost,
            'package_info' => $isOwnMeat ? 'Bawa Sendiri' : number_format($meatNeeded).' gram daging pasar',
            'note' => $isOwnMeat ? 'Bawa sendiri (Rp 0)' : 'Daging segar pasar',
            'is_meat' => true,
            'own_meat' => $isOwnMeat,
            'recipe_meta' => [
                'v' => 2,
                'flour_mode' => $flourMode,
                'flour_type' => $flourType,
                'secondary_flour_type' => $secondaryFlourType,
                'flour_blend_ratio' => $flourBlendRatio,
                'skipped_core_spices' => $skippedCoreSpices,
            ],
        ];

        // 2. Tepung Pilihan (Campur 2 Tepung atau 1 Jenis)
        $flourPreviewParts = [];
        if ($flourNeeded > 0.0) {
            if ($isBlendFlour) {
                $primaryGrams = (float) round($flourNeeded * ($blendPart1 / ($blendPart1 + $blendPart2)));
                $secondaryGrams = max(0.0, $flourNeeded - $primaryGrams);

                if ($primaryGrams > 0.0) {
                    $primaryLine = $this->buildFlourBreakdownItem($flourType, $primaryFlourMaterial, $primaryGrams);
                    $items[] = $primaryLine;
                    $flourPreviewParts[] = [
                        'label' => $this->flourDisplayLabel($flourType),
                        'grams' => $primaryGrams,
                        'packs' => (int) ($primaryLine['packs_needed'] ?? 0),
                        'package_unit' => (string) ($primaryLine['package_unit'] ?? 'Pack'),
                        'is_loose' => (bool) ($primaryLine['is_loose'] ?? false),
                    ];
                }

                if ($secondaryGrams > 0.0) {
                    $secondaryLine = $this->buildFlourBreakdownItem($secondaryFlourType, $secondaryFlourMaterial, $secondaryGrams);
                    $items[] = $secondaryLine;
                    $flourPreviewParts[] = [
                        'label' => $this->flourDisplayLabel($secondaryFlourType),
                        'grams' => $secondaryGrams,
                        'packs' => (int) ($secondaryLine['packs_needed'] ?? 0),
                        'package_unit' => (string) ($secondaryLine['package_unit'] ?? 'Pack'),
                        'is_loose' => (bool) ($secondaryLine['is_loose'] ?? false),
                    ];
                }
            } else {
                $singleLine = $this->buildFlourBreakdownItem($flourType, $primaryFlourMaterial, $flourNeeded);
                $items[] = $singleLine;
                $flourPreviewParts[] = [
                    'label' => $this->flourDisplayLabel($flourType),
                    'grams' => $flourNeeded,
                    'packs' => (int) ($singleLine['packs_needed'] ?? 0),
                    'package_unit' => (string) ($singleLine['package_unit'] ?? 'Pack'),
                    'is_loose' => (bool) ($singleLine['is_loose'] ?? false),
                ];
            }
        }

        // 3. Bumbu & Pengikat Racikan Umum
        $coreSpicePreview = $this->buildCoreSpicePreview($coreSeasoningSpecs, $skippedLookup, $weight, $spiceScale);
        foreach ($activeSeasoningSpecs as $spec) {
            $seasoningLine = $this->buildCoreSeasoningBreakdownItem($spec, $weight, $spiceScale);
            if ($seasoningLine !== null) {
                $items[] = $seasoningLine;
            }
        }

        // 4. Jasa Selepan (Penggilingan)
        if ($useGrinding) {
            $grindingFee = round(($weight / 1000.0) * $grindingRate, 2);
            $items[] = [
                'material_id' => null,
                'name' => 'Jasa Selepan Pasar',
                'weight' => $weight,
                'unit' => 'gram',
                'price_per_gram' => $grindingRate / 1000.0,
                'cost' => $grindingFee,
                'proportional_cost' => $grindingFee,
                'market_cost' => $grindingFee,
                'package_info' => 'Termasuk es batu penggilingan',
                'note' => 'Rp '.number_format($grindingRate, 0, ',', '.').' / kg daging (termasuk es batu giling)',
                'is_meat' => false,
                'own_meat' => false,
                'is_service' => true,
            ];
        }

        // 5. Bahan Tambahan & Pelengkap Kios (Opsional)
        if (! empty($extraPreviewItems)) {
            $items = array_merge($items, $extraPreviewItems);
        }

        return array_merge($baseState, [
            'meatWeight' => $meatWeight,
            'coreSpicePreview' => $coreSpicePreview,
            'flourBlendPreview' => [
                'total_grams' => $flourNeeded,
                'parts' => $flourPreviewParts,
            ],
            'breakdown' => $items,
            'totalProportionalCost' => round((float) array_sum(array_column($items, 'proportional_cost')), 2),
            'totalMarketCost' => round((float) array_sum(array_column($items, 'market_cost')), 2),
        ]);
    }
}
