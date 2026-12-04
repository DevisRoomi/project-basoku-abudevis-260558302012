<?php

namespace App\Livewire;

use App\Models\Material;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RecipeFormula;
use App\Models\SavedRecipe;
use App\Support\CheckoutHelper;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

class RecipeCalculator extends Component
{
    /** @var list<string> */
    public const VALID_FLOUR_KEYS = ['tapioka', 'probakso', 'sagu', 'terigu'];

    /** @var list<string> */
    public const VALID_BLEND_RATIOS = ['1:1', '2:1', '1:2', '3:1'];

    /** Apakah komponen disematkan di beranda (mengatur heading H2 vs H1) */
    public bool $embedded = false;

    /** Mode kalkulasi: 'weight' (berdasarkan berat) atau 'budget' (berdasarkan anggaran) */
    public string $calculationMode = 'weight';

    /** Nilai anggaran dalam rupiah (default Rp 150.000 diisi di mount() agar tidak reset saat dikosongkan) */
    public int|float|string|null $budget = null;

    /** Pesan kesalahan jika anggaran tidak mencukupi standar minimum 500g */
    #[Locked]
    public ?string $budgetError = null;

    /** Pesan peringatan jika bahan inti yang dipilih sedang habis di kios */
    #[Locked]
    public ?string $availabilityError = null;

    /** Daftar harga & status ketersediaan bahan aktif dari database untuk tampilan UI */
    #[Locked]
    public array $catalogPrices = [];

    /** Mode racikan: 'start_from_zero', 'own_meat', atau 'ingredients_only' */
    public string $startType = 'start_from_zero';

    /** Jenis daging utama: 'sapi' atau 'ayam' */
    public string $meatType = 'sapi';

    /** Berat daging dalam gram (default 1.000g / 1 kg diisi di mount(); minimal 500g; toleran input string/kosong agar tidak crash 500) */
    public int|string|null $meatWeight = null;

    /** Preferensi karakter racikan: 'enak', 'seimbang', 'ekonomis', atau 'kustom' (default 'seimbang') */
    public string $preference = 'seimbang';

    /** Persentase tepung kustom jika preference = 'kustom' (10% s/d 450%; default 20 diisi di mount()) */
    public int|string|null $customFlourRatio = null;

    /** Mode pilihan tepung: 'blend' (campur 2 tepung, default Tapioka + Sagu 1:1) atau 'single' (1 jenis) */
    public string $flourMode = 'blend';

    /** Varian tepung utama: 'tapioka', 'probakso', 'sagu', 'terigu' */
    public string $flourType = 'tapioka';

    /** Varian tepung kedua jika flourMode = 'blend' */
    public string $secondaryFlourType = 'sagu';

    /** Perbandingan bagian campuran 2 tepung tanpa persentase: '1:1', '2:1', '1:2', '3:1' */
    public string $flourBlendRatio = '1:1';

    /** Daftar slug bumbu/pengikat inti yang sengaja di-skip oleh pembeli (mis. tanpa micin) */
    #[Locked]
    public array $skippedCoreSpices = [];

    /** Pratinjau live daftar bumbu inti untuk merender chip toggle 1-klik di Step 6 */
    #[Locked]
    public array $coreSpicePreview = [];

    /** Pratinjau live pembagian gram & pack tepung untuk kotak info Step 4 */
    #[Locked]
    public array $flourBlendPreview = [];

    /** Filter kategori awal untuk mode Beli Bahan Saja (mendukung lompatan cepat pasca-checkout) */
    public string $looseCategoryFilter = 'all';

    /** Status formula simulasi atau resmi dari kios */
    #[Locked]
    public bool $isSimulation = true;

    /** Nama formula aktif */
    #[Locked]
    public ?string $formulaName = null;

    /** Apakah menggunakan jasa selepan (penggilingan) */
    public bool $useGrinding = true;

    /** Rincian bahan terpakai dan estimasi biaya per bahan */
    #[Locked]
    public array $breakdown = [];

    /** Total biaya bahan terpakai (proporsional riil adonan) */
    #[Locked]
    public float $totalProportionalCost = 0;

    /** Total estimasi uang belanja kemasan di pasar */
    #[Locked]
    public float $totalMarketCost = 0;

    /** State modal checkout pesanan */
    public bool $showCheckoutModal = false;

    /** Form data checkout */
    public string $customerName = '';

    public string $customerPhone = '';

    public string $pickupTime = '';

    #[Locked]
    public string $sellerWaNumber = '6285122797969';

    /** State layar konfirmasi pasca-checkout (anti-hilang kode & anti-double-order) */
    #[Locked]
    public ?string $confirmedOrderCode = null;

    #[Locked]
    public float $confirmedOrderTotal = 0.0;

    #[Locked]
    public ?string $confirmedPickupLabel = null;

    #[Locked]
    public ?string $confirmedWaUrl = null;

    #[Locked]
    public ?string $confirmedTrackUrl = null;

    /** Snapshot total harga saat modal checkout dibuka untuk mendeteksi perubahan harga admin di tengah checkout */
    #[Locked]
    public ?float $checkoutQuotedTotal = null;

    /** State modal simpan racikan ke laboratorium saya */
    public bool $showSaveModal = false;

    public string $recipeName = '';

    /** Bahan tambahan & bumbu pelengkap [material_id => qty] */
    #[Locked]
    public array $extraItems = [];

    public function mount(): void
    {
        if ($this->meatWeight === null) {
            $this->meatWeight = 1000;
        }
        if ($this->budget === null) {
            $this->budget = 150000;
        }
        if ($this->customFlourRatio === null) {
            $this->customFlourRatio = 20;
        }

        $this->sellerWaNumber = (string) config('services.kiosk.wa_number', '6285122797969');

        $preset = request()->query('preset');
        if (is_string($preset) && in_array($preset, ['enak', 'seimbang', 'ekonomis', 'kustom'], true)) {
            $this->preference = $preset;
        }

        $recipeId = request()->integer('recipe_id');
        if ($recipeId > 0 && Auth::check()) {
            $saved = SavedRecipe::where('user_id', Auth::id())->find($recipeId);
            if ($saved) {
                $validStartTypes = ['start_from_zero', 'own_meat', 'ingredients_only'];
                $validPreferences = ['enak', 'seimbang', 'ekonomis', 'kustom', 'urat', 'bahan_saja', 'belanja_katalog'];

                $this->startType = in_array($saved->start_type, $validStartTypes, true)
                    ? $saved->start_type
                    : 'start_from_zero';
                $this->preference = in_array($saved->preference, $validPreferences, true)
                    ? (in_array($saved->preference, ['urat', 'bahan_saja', 'belanja_katalog'], true) ? 'kustom' : $saved->preference)
                    : 'seimbang';
                $this->meatWeight = $this->startType === 'ingredients_only'
                    ? 0
                    : max(500, min(50000, (int) $saved->meat_weight));

                $this->restoreDetailsFromSavedRecipe($saved);
            }
        }

        $sessionExtras = session()->pull('selected_materials');
        if (is_array($sessionExtras) && ! empty($sessionExtras)) {
            $this->importTransferredCatalogMaterials($sessionExtras);
        }

        if (Auth::check() && ($draft = session()->pull('calculator_draft')) && is_array($draft)) {
            $this->calculationMode = in_array($draft['calculationMode'] ?? '', ['weight', 'budget'], true) ? $draft['calculationMode'] : $this->calculationMode;
            $this->budget = isset($draft['budget']) && is_numeric($draft['budget']) ? (float) $draft['budget'] : $this->budget;
            $this->startType = in_array($draft['startType'] ?? '', ['start_from_zero', 'own_meat', 'ingredients_only'], true) ? $draft['startType'] : $this->startType;
            $this->meatType = in_array($draft['meatType'] ?? '', ['sapi', 'ayam'], true) ? $draft['meatType'] : $this->meatType;
            $this->meatWeight = isset($draft['meatWeight']) && is_numeric($draft['meatWeight']) ? (int) $draft['meatWeight'] : $this->meatWeight;
            $this->flourMode = in_array($draft['flourMode'] ?? '', ['blend', 'single'], true) ? $draft['flourMode'] : $this->flourMode;
            $this->flourType = in_array($draft['flourType'] ?? '', self::VALID_FLOUR_KEYS, true) ? $draft['flourType'] : $this->flourType;
            $this->secondaryFlourType = in_array($draft['secondaryFlourType'] ?? '', self::VALID_FLOUR_KEYS, true) ? $draft['secondaryFlourType'] : $this->secondaryFlourType;
            $this->flourBlendRatio = in_array($draft['flourBlendRatio'] ?? '', self::VALID_BLEND_RATIOS, true) ? $draft['flourBlendRatio'] : $this->flourBlendRatio;
            $this->preference = in_array($draft['preference'] ?? '', ['enak', 'seimbang', 'ekonomis', 'kustom'], true) ? $draft['preference'] : $this->preference;
            $this->customFlourRatio = isset($draft['customFlourRatio']) && is_numeric($draft['customFlourRatio']) ? max(10, min(450, (int) $draft['customFlourRatio'])) : $this->customFlourRatio;
            $this->useGrinding = (bool) ($draft['useGrinding'] ?? $this->useGrinding);
            if (is_array($draft['skippedCoreSpices'] ?? null)) {
                $scalarDraftSkipped = array_filter($draft['skippedCoreSpices'], static fn (mixed $v): bool => is_scalar($v));
                $this->skippedCoreSpices = array_values(array_filter(array_map('strval', $scalarDraftSkipped)));
            }
            if (is_array($draft['extraItems'] ?? null)) {
                $this->extraItems = $draft['extraItems'];
            }
            $this->calculateEstimation();
            $this->recipeName = $this->defaultRecipeName();
            $this->showSaveModal = true;

            return;
        }

        $this->calculateEstimation();
    }

    /**
     * Impor item yang ditransfer dari Katalog Bahan secara cerdas:
     * - Item 'daging' dipetakan ke daging utama kalkulator agar tidak terhitung ganda.
     * - Jika membawa daging + 1 tepung, otomatis set mode 1 jenis tepung; jika 2 tepung berbeda, set mode campur.
     * - Jika hanya membawa bahan non-daging, otomatis aktifkan mode 'ingredients_only'.
     *
     * @param  array<int|string, mixed>  $selectedMaterials
     */
    protected function importTransferredCatalogMaterials(array $selectedMaterials): void
    {
        $ids = array_values(array_filter(array_map('intval', array_keys($selectedMaterials)), fn (int $id) => $id > 0));
        if (empty($ids)) {
            return;
        }

        $materials = Material::whereIn('id', $ids)->where('is_available', true)->get()->keyBy('id');
        $nonMeatExtras = [];
        $transferredMeatGrams = 0;
        $primaryMeatMapped = false;
        $ignoredMeats = [];
        $transferredFlours = [];

        foreach ($selectedMaterials as $matId => $rawQty) {
            $id = (int) $matId;
            $qty = min(100, max(0, (int) $rawQty));
            if ($qty <= 0 || ! isset($materials[$id])) {
                continue;
            }

            $mat = $materials[$id];
            $category = strtolower((string) $mat->category);

            if ($category === 'daging') {
                $detectedMeatType = str_contains(strtolower((string) $mat->name), 'ayam') ? 'ayam' : 'sapi';
                if (! $primaryMeatMapped) {
                    $this->startType = 'start_from_zero';
                    $this->meatType = $detectedMeatType;
                    $transferredMeatGrams = (int) round($qty * $mat->effectivePackageWeight(1000.0));
                    $primaryMeatMapped = true;
                } elseif ($detectedMeatType === $this->meatType) {
                    $transferredMeatGrams += (int) round($qty * $mat->effectivePackageWeight(1000.0));
                } else {
                    $ignoredMeats[] = $mat->name;
                }
            } elseif ($category === 'tepung') {
                $transferredFlours[$id] = ['material' => $mat, 'qty' => $qty];
            } else {
                $nonMeatExtras[$id] = $qty;
            }
        }

        if ($ignoredMeats !== []) {
            session()->flash(
                'calculator_notice',
                'Kalkulator hanya mendukung 1 jenis daging utama per racikan. '.implode(', ', $ignoredMeats).' tidak digabungkan agar hitungan tetap akurat.'
            );
        }

        if ($transferredMeatGrams > 0) {
            $this->meatWeight = max(500, min(50000, $transferredMeatGrams));
            $this->useGrinding = true;

            $mappedFlours = [];
            foreach ($transferredFlours as $id => $entry) {
                $flourKey = $this->detectFlourTypeFromName((string) $entry['material']->name);
                if ($flourKey !== null && count($mappedFlours) < 2 && ! isset($mappedFlours[$flourKey])) {
                    $mappedFlours[$flourKey] = (float) ($entry['qty'] * $entry['material']->effectivePackageWeight(500.0));
                } else {
                    $nonMeatExtras[$id] = $entry['qty'];
                }
            }

            if (count($mappedFlours) === 1) {
                $firstKey = (string) array_key_first($mappedFlours);
                $flourGrams = (float) $mappedFlours[$firstKey];
                $this->flourMode = 'single';
                $this->flourType = $firstKey;
                $ratioPercent = (int) floor(($flourGrams / max(1, (int) $this->meatWeight)) * 100.0);
                $this->preference = 'kustom';
                $this->customFlourRatio = max(10, min(450, $ratioPercent));
            } elseif (count($mappedFlours) === 2) {
                $keys = array_keys($mappedFlours);
                $grams = array_values($mappedFlours);
                $this->flourMode = 'blend';
                $this->flourType = (string) $keys[0];
                $this->secondaryFlourType = (string) $keys[1];
                $this->flourBlendRatio = $this->inferClosestBlendRatio((float) $grams[0], (float) $grams[1]);
                $totalFlourGrams = (float) ($grams[0] + $grams[1]);
                $ratioPercent = (int) floor(($totalFlourGrams / max(1, (int) $this->meatWeight)) * 100.0);
                $this->preference = 'kustom';
                $this->customFlourRatio = max(10, min(450, $ratioPercent));
            }
        } else {
            foreach ($transferredFlours as $id => $entry) {
                $nonMeatExtras[$id] = $entry['qty'];
            }

            if (! empty($nonMeatExtras)) {
                $this->startType = 'ingredients_only';
                $this->meatWeight = 0;
                $this->useGrinding = false;
            }
        }

        if (! empty($nonMeatExtras)) {
            $this->extraItems = $nonMeatExtras;
        }
    }

    /**
     * Deteksi kunci varian tepung utama kalkulator dari nama bahan katalog.
     */
    protected function detectFlourTypeFromName(string $name): ?string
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
    protected function inferClosestBlendRatio(float $primaryGrams, float $secondaryGrams): string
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
     * Pulihkan parameter racikan lengkap (jenis daging, mode campur/tunggal tepung, rasio kustom,
     * bumbu yang di-skip, selepan, dan pelengkap) dari JSON resep tersimpan, termasuk resep versi lama.
     */
    protected function restoreDetailsFromSavedRecipe(SavedRecipe $saved): void
    {
        $details = $saved->recipe_details;
        if (! is_array($details) || empty($details)) {
            return;
        }

        $hasGrinding = false;
        $restoredExtras = [];
        $foundCoreFlours = [];
        $totalCoreFlourGrams = 0.0;
        $metaRestored = false;

        foreach ($details as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (! $metaRestored && is_array($item['recipe_meta'] ?? null)) {
                $meta = $item['recipe_meta'];
                if (in_array($meta['flour_mode'] ?? '', ['blend', 'single'], true)) {
                    $this->flourMode = $meta['flour_mode'];
                }
                if (in_array($meta['flour_type'] ?? '', self::VALID_FLOUR_KEYS, true)) {
                    $this->flourType = $meta['flour_type'];
                }
                if (in_array($meta['secondary_flour_type'] ?? '', self::VALID_FLOUR_KEYS, true)) {
                    $this->secondaryFlourType = $meta['secondary_flour_type'];
                }
                if (in_array($meta['flour_blend_ratio'] ?? '', self::VALID_BLEND_RATIOS, true)) {
                    $this->flourBlendRatio = $meta['flour_blend_ratio'];
                }
                if (is_array($meta['skipped_core_spices'] ?? null)) {
                    $scalarMetaSkipped = array_filter($meta['skipped_core_spices'], static fn (mixed $v): bool => is_scalar($v));
                    $this->skippedCoreSpices = array_values(array_filter(array_map('strval', $scalarMetaSkipped)));
                }
                $metaRestored = true;
            }

            $name = strtolower((string) ($item['name'] ?? ''));

            if (! empty($item['is_extra']) && ! empty($item['material_id'])) {
                $matId = (int) $item['material_id'];
                $qty = min(100, max(0, isset($item['qty']) ? (int) $item['qty'] : 1));
                if ($qty > 0) {
                    $restoredExtras[$matId] = $qty;
                }

                continue;
            }

            if (! empty($item['is_meat']) || str_contains($name, 'daging')) {
                $this->meatType = str_contains($name, 'ayam') ? 'ayam' : 'sapi';

                continue;
            }

            $detectedFlourKey = $this->detectFlourTypeFromName($name);
            $isFlourItem = ! empty($item['is_flour_core'])
                || $detectedFlourKey !== null
                || str_contains($name, 'tepung');

            if ($isFlourItem && $this->startType !== 'ingredients_only') {
                $flourKey = is_string($item['flour_key'] ?? null) && in_array($item['flour_key'], self::VALID_FLOUR_KEYS, true)
                    ? $item['flour_key']
                    : ($detectedFlourKey ?? 'tapioka');
                $flourGrams = (float) ($item['weight'] ?? 0);
                $totalCoreFlourGrams += max(0.0, $flourGrams);
                $foundCoreFlours[] = ['key' => $flourKey, 'grams' => $flourGrams];
            }

            // Migrasi otomatis item ingredients_only lama (berbasis 'packs') ke extraItems agar dapat diedit/dihapus di UI
            if ($this->startType === 'ingredients_only' && isset($item['packs'])) {
                $packs = min(100, max(0, (int) $item['packs']));
                if ($packs > 0 && ! empty($item['material_id'])) {
                    $restoredExtras[(int) $item['material_id']] = $packs;
                } elseif ($packs > 0) {
                    $legacySlug = match (true) {
                        str_contains($name, 'bawang') => 'bawang-putih-kupas',
                        str_contains($name, 'garam') => 'garam-kasar',
                        str_contains($name, 'probakso') => 'tepung-probakso',
                        str_contains($name, 'sagu') => 'tepung-sagu',
                        str_contains($name, 'terigu') => 'tepung-terigu',
                        $isFlourItem => 'tepung-tapioka',
                        default => null,
                    };
                    $legacyMaterial = $legacySlug ? Material::cachedAll()->firstWhere('slug', $legacySlug) : null;
                    if ($legacyMaterial) {
                        $restoredExtras[$legacyMaterial->id] = $packs;
                    }
                }
            }

            if (str_contains($name, 'selepan')) {
                $hasGrinding = true;
            }
        }

        if (! $metaRestored && $this->startType !== 'ingredients_only') {
            if (count($foundCoreFlours) >= 2 && $foundCoreFlours[0]['key'] !== $foundCoreFlours[1]['key']) {
                $this->flourMode = 'blend';
                $this->flourType = $foundCoreFlours[0]['key'];
                $this->secondaryFlourType = $foundCoreFlours[1]['key'];
                $this->flourBlendRatio = $this->inferClosestBlendRatio($foundCoreFlours[0]['grams'], $foundCoreFlours[1]['grams']);
            } elseif (count($foundCoreFlours) === 1) {
                $this->flourMode = 'single';
                $this->flourType = $foundCoreFlours[0]['key'];
            }
        }

        if ($this->preference === 'kustom' && (int) $this->meatWeight > 0 && $totalCoreFlourGrams > 0.0) {
            $this->customFlourRatio = max(10, min(450, (int) round(($totalCoreFlourGrams / (int) $this->meatWeight) * 100)));
        }

        if ($this->startType !== 'ingredients_only') {
            $this->useGrinding = $hasGrinding;
        }

        if (! empty($restoredExtras)) {
            // Untuk resep legacy tanpa recipe_meta v2 pada mode racikan daging, hindari duplikasi bumbu ekstra dengan men-skip slug inti-nya sambil mempertahankan qty asli
            if (! $metaRestored && $this->startType !== 'ingredients_only') {
                $coreSeasoningsById = RecipeFormula::orderedCoreSeasonings(Material::cachedAll())->keyBy('id');
                $autoSkipSlugs = [];
                foreach (array_keys($restoredExtras) as $extraMatId) {
                    if ($coreSeasoningsById->has($extraMatId)) {
                        $autoSkipSlugs[] = (string) $coreSeasoningsById->get($extraMatId)->slug;
                    }
                }
                if ($autoSkipSlugs !== []) {
                    $this->skippedCoreSpices = array_values(array_unique(array_merge($this->skippedCoreSpices, $autoSkipSlugs)));
                }
            }
            $this->extraItems = $restoredExtras;
        }
    }

    public function updatingStartType(string $value): void
    {
        if ($value !== 'start_from_zero') {
            $this->calculationMode = 'weight';
        }

        if ($this->startType === 'ingredients_only' && $value !== 'ingredients_only') {
            if (! is_numeric($this->meatWeight) || (int) $this->meatWeight < 500) {
                $this->meatWeight = 1000;
            }
            $this->useGrinding = true;
        }
    }

    public function updatingFlourType(string $value): void
    {
        if ($this->flourMode === 'blend' && in_array($value, self::VALID_FLOUR_KEYS, true) && $value === $this->secondaryFlourType) {
            $previous = in_array($this->flourType, self::VALID_FLOUR_KEYS, true) ? $this->flourType : 'tapioka';
            $this->secondaryFlourType = ($previous !== $value)
                ? $previous
                : ($value === 'sagu' ? 'tapioka' : 'sagu');
        }
    }

    public function updatingSecondaryFlourType(string $value): void
    {
        if ($this->flourMode === 'blend' && in_array($value, self::VALID_FLOUR_KEYS, true) && $value === $this->flourType) {
            $previous = in_array($this->secondaryFlourType, self::VALID_FLOUR_KEYS, true) ? $this->secondaryFlourType : 'sagu';
            $this->flourType = ($previous !== $value)
                ? $previous
                : ($value === 'tapioka' ? 'sagu' : 'tapioka');
        }
    }

    public function setFlourMode(string $mode): void
    {
        $this->flourMode = in_array($mode, ['blend', 'single'], true) ? $mode : 'blend';
        if ($this->flourMode === 'blend' && $this->flourType === $this->secondaryFlourType) {
            $this->secondaryFlourType = $this->flourType === 'sagu' ? 'tapioka' : 'sagu';
        }
        $this->calculateEstimation();
    }

    /**
     * Toggle skip / aktifkan 1 bahan bumbu inti racikan umum.
     */
    public function toggleCoreSpice(string $slug): void
    {
        $cleanSlug = trim($slug);
        if ($cleanSlug === '') {
            return;
        }

        if (in_array($cleanSlug, $this->skippedCoreSpices, true)) {
            $this->skippedCoreSpices = array_values(array_diff($this->skippedCoreSpices, [$cleanSlug]));
        } else {
            $this->skippedCoreSpices[] = $cleanSlug;
            $this->skippedCoreSpices = array_values(array_unique($this->skippedCoreSpices));
        }

        $this->calculateEstimation();
    }

    /**
     * Aktifkan kembali seluruh bumbu & pengikat inti racikan umum.
     */
    public function resetCoreSpices(): void
    {
        $this->skippedCoreSpices = [];
        $this->calculateEstimation();
    }

    /**
     * Lompat cepat pasca-checkout untuk membuat pesanan pelengkap mangkok (mie soun, saos, kecap, seledri, bawang goreng).
     */
    public function startFollowUpPelengkapOrder(): void
    {
        $this->showCheckoutModal = false;
        $this->resetConfirmedOrder();
        $this->resetErrorBag();
        $this->startType = 'ingredients_only';
        $this->extraItems = [];
        $this->looseCategoryFilter = 'pelengkap_kuah';
        $this->calculateEstimation();
    }

    /**
     * Daftar preset formula aktif (enak, seimbang, ekonomis) langsung dari database admin.
     *
     * @return array<string, array{code: string, name: string, description: string, meat_ratio: float, flour_ratio: float, spice_ratio: float, flour_pct: string, ratio_label: string, explicit_ratio: string, per_kg_example: string, is_simulation: bool}>
     */
    public function getPresetFormulasProperty(): array
    {
        return RecipeFormula::orderedPresets();
    }

    public function incrementExtra(int $materialId): void
    {
        if ($materialId <= 0) {
            return;
        }

        $current = (int) ($this->extraItems[$materialId] ?? 0);
        $this->extraItems[$materialId] = min(100, max(0, $current) + 1);
        $this->calculateEstimation();
    }

    public function decrementExtra(int $materialId): void
    {
        if (isset($this->extraItems[$materialId])) {
            $next = ((int) $this->extraItems[$materialId]) - 1;
            if ($next <= 0) {
                unset($this->extraItems[$materialId]);
            } else {
                $this->extraItems[$materialId] = min(100, $next);
            }
            $this->calculateEstimation();
        }
    }

    public function removeExtra(int $materialId): void
    {
        unset($this->extraItems[$materialId]);
        $this->calculateEstimation();
    }

    public function clearExtras(): void
    {
        $this->extraItems = [];
        $this->calculateEstimation();
    }

    public function getAvailableExtraMaterialsProperty()
    {
        $isLooseMode = $this->startType === 'ingredients_only';

        return Material::cachedAll()
            ->where('is_available', true)
            ->sortBy(function (Material $material) use ($isLooseMode): string {
                $cat = strtolower((string) $material->category);
                $isServing = $material->isServingComplement();

                if ($isLooseMode) {
                    $rank = match (true) {
                        $cat === 'daging' => 1,
                        $isServing => 2,
                        $cat === 'tepung' => 3,
                        $cat === 'bumbu' => 4,
                        default => 5,
                    };
                } else {
                    // Di Step 8 mode racikan, semua bahan (pelengkap kuah, bumbu/pengikat inti, tepung, daging) bisa dibeli eceran/tambahan
                    $rank = match (true) {
                        $isServing => 1,
                        $cat === 'daging' => 4,
                        $cat === 'tepung' => 3,
                        default => 2,
                    };
                }

                return sprintf('%02d|%s|%s', $rank, $cat, strtolower((string) $material->name));
            })
            ->values();
    }

    public function updated(?string $property = null): void
    {
        if (in_array($property, ['customerName', 'customerPhone', 'pickupTime', 'recipeName', 'looseCategoryFilter'], true)) {
            return;
        }

        $this->calculateEstimation();
    }

    /**
     * Normalisasi input numerik mentah (mendukung kosong/null/koma tanpa TypeError Livewire).
     */
    protected function parseNumericInput(mixed $value, float $default): float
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
    protected function computeCustomSpiceRatio(float $flourRatio): float
    {
        return max(0.05, round(0.04 + (0.04 * max(0.0, $flourRatio)), 4));
    }

    /**
     * Pasangan angka bagian perbandingan campuran 2 tepung (tanpa persen).
     *
     * @return array{0: int, 1: int}
     */
    protected function blendRatioParts(): array
    {
        return match ($this->flourBlendRatio) {
            '2:1' => [2, 1],
            '1:2' => [1, 2],
            '3:1' => [3, 1],
            default => [1, 1],
        };
    }

    /**
     * Label singkat nama varian tepung untuk tampilan struk & pesan WhatsApp.
     */
    protected function flourDisplayLabel(string $flourKey): string
    {
        return match ($flourKey) {
            'probakso' => 'ProBakso',
            'sagu' => 'Sagu',
            'terigu' => 'Terigu',
            default => 'Tapioka',
        };
    }

    /**
     * Ringkasan label tepung aktif (mis. "Tapioka + Sagu (1:1)" atau "Tapioka").
     */
    public function activeFlourSummary(bool $withRatio = false): string
    {
        if ($this->flourMode === 'blend' && $this->flourType !== $this->secondaryFlourType) {
            $base = $this->flourDisplayLabel($this->flourType).' + '.$this->flourDisplayLabel($this->secondaryFlourType);

            return $withRatio ? "{$base} ({$this->flourBlendRatio})" : $base;
        }

        return $this->flourDisplayLabel($this->flourType);
    }

    /**
     * Nama bawaan racikan untuk modal Simpan Racikan dan pemulihan draft pasca-login.
     */
    protected function defaultRecipeName(): string
    {
        if ($this->startType === 'ingredients_only') {
            return 'Belanja Bahan Kios ('.count($this->breakdown).' Item)';
        }

        $effectiveCustomRatio = max(10, min(450, (int) round($this->parseNumericInput($this->customFlourRatio, 20.0))));
        $effectiveWeight = max(500, min(50000, (int) round($this->parseNumericInput($this->meatWeight, 500.0))));
        $prefLabel = $this->preference === 'kustom'
            ? 'Kustom '.$effectiveCustomRatio.'%'
            : ucfirst($this->preference);

        return 'Racikan '.ucfirst($this->meatType).' '.$prefLabel.' ('.$effectiveWeight.'g)';
    }

    /**
     * Resolve daftar bumbu & pengikat inti dari database (atau fallback 7 bumbu jika tabel kosong).
     *
     * @param  Collection<int, Material>  $allMaterials
     * @return list<array{slug: string, material: ?Material, material_id: ?int, name: string, selling_mode: string, dose_per_kg: float, pkg_weight: float, pkg_price: float, pkg_unit: string, price_per_gram: float, is_available: bool}>
     */
    protected function resolveCoreSeasoningSpecs(Collection $allMaterials, bool $hasCatalogRecords): array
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
    protected function buildFlourBreakdownItem(string $flourKey, ?Material $flourMaterial, float $gramsNeeded): array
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
    protected function simulateFlourMarketCost(string $flourKey, ?Material $flourMaterial, float $gramsNeeded): float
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
    protected function buildCoreSeasoningBreakdownItem(array $spec, int $weightGrams, float $spiceScale): ?array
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
    protected function simulateCoreSeasoningMarketCost(array $spec, int $weightGrams, float $spiceScale): float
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
     * Hitung estimasi racikan berdasarkan berat atau anggaran.
     * Menggunakan Formula Rasio Dinamis (Database-Driven Ratios), campuran 2 tepung (Pendekatan 2),
     * dan bumbu racikan umum dinamis (dengan opsi skip 1-klik).
     */
    public function calculateEstimation(bool $freshFromDatabase = false): void
    {
        $this->budgetError = null;
        $this->availabilityError = null;
        $this->coreSpicePreview = [];
        $this->flourBlendPreview = [];

        // 0. Normalisasi & whitelist seluruh properti mode/enum agar kebal manipulasi state client
        if (! in_array($this->calculationMode, ['weight', 'budget'], true)) {
            $this->calculationMode = 'weight';
        }
        if (! in_array($this->startType, ['start_from_zero', 'own_meat', 'ingredients_only'], true)) {
            $this->startType = 'start_from_zero';
        }
        // Mode Anggaran hanya berlaku untuk 'Mulai dari Nol'; pembeli yang bawa daging sendiri selalu memakai berat daging bawaannya
        if ($this->startType !== 'start_from_zero') {
            $this->calculationMode = 'weight';
        }
        if (! in_array($this->meatType, ['sapi', 'ayam'], true)) {
            $this->meatType = 'sapi';
        }
        if (! in_array($this->flourMode, ['blend', 'single'], true)) {
            $this->flourMode = 'blend';
        }
        if (! in_array($this->flourType, self::VALID_FLOUR_KEYS, true)) {
            $this->flourType = 'tapioka';
        }
        if (! in_array($this->secondaryFlourType, self::VALID_FLOUR_KEYS, true)) {
            $this->secondaryFlourType = 'sagu';
        }
        if ($this->flourMode === 'blend' && $this->flourType === $this->secondaryFlourType) {
            $this->secondaryFlourType = $this->flourType === 'sagu' ? 'tapioka' : 'sagu';
        }
        if (! in_array($this->flourBlendRatio, self::VALID_BLEND_RATIOS, true)) {
            $this->flourBlendRatio = '1:1';
        }
        if (! in_array($this->preference, ['enak', 'seimbang', 'ekonomis', 'kustom'], true)) {
            $this->preference = 'kustom';
        }

        // 1. Ambil data formula rasio dari database (Model RecipeFormula) dengan normalisasi per-1 bagian daging
        if ($this->preference === 'kustom') {
            $effectiveCustomRatio = max(10, min(450, (int) round($this->parseNumericInput($this->customFlourRatio, 20.0))));
            if ($this->customFlourRatio !== null && $this->customFlourRatio !== '') {
                $this->customFlourRatio = $effectiveCustomRatio;
            }
            $meatRatio = 1.0;
            $flourRatio = (float) ($effectiveCustomRatio / 100.0);
            $spiceRatio = $this->computeCustomSpiceRatio($flourRatio);
            $this->isSimulation = true;
            $this->formulaName = 'Racikan Kustom ('.$effectiveCustomRatio.'% Tepung)';
        } else {
            $defaultFormulas = RecipeFormula::defaultFormulas();
            $fallback = $defaultFormulas[$this->preference] ?? $defaultFormulas['seimbang'];

            try {
                $formula = $freshFromDatabase
                    ? RecipeFormula::query()->where('code', $this->preference)->first()
                    : RecipeFormula::cachedAll()->firstWhere('code', $this->preference);
            } catch (\Throwable $e) {
                Log::error('RecipeCalculator gagal memuat formula rasio dari database.', [
                    'preference' => $this->preference,
                    'error' => $e->getMessage(),
                ]);
                $formula = null;
            }

            $rawMeatRatio = (float) ($formula?->meat_ratio ?? $fallback['meat_ratio']);
            $rawFlourRatio = (float) ($formula?->flour_ratio ?? $fallback['flour_ratio']);
            $rawSpiceRatio = (float) ($formula?->spice_ratio ?? $fallback['spice_ratio']);

            // Normalisasi terhadap acuan 1 bagian daging agar berat pilihan user, header struk, dan ongkos selepan selalu sinkron
            $meatRatio = 1.0;
            $flourRatio = RecipeFormula::normalizedFlourRatio($rawMeatRatio, $rawFlourRatio);
            $spiceRatio = RecipeFormula::normalizedSpiceRatio($rawMeatRatio, $rawSpiceRatio);
            $this->isSimulation = (bool) ($formula ? $formula->is_simulation : $fallback['is_simulation']);
            $this->formulaName = (string) ($formula?->name ?? $fallback['name']);
        }

        $spiceScale = RecipeFormula::spiceScaleFactor($spiceRatio);

        // 2. Ambil seluruh master bahan (segar langsung dari DB saat checkout agar tidak pernah memakai harga/stok basi)
        try {
            $allMaterials = $freshFromDatabase
                ? Material::freshAll()
                : Material::cachedAll();
        } catch (\Throwable $e) {
            Log::error('RecipeCalculator gagal memuat daftar bahan dari database.', [
                'error' => $e->getMessage(),
                'fresh' => $freshFromDatabase,
            ]);

            if ($freshFromDatabase) {
                $this->availabilityError = 'Gagal memverifikasi stok dan harga bahan terbaru dari server. Silakan coba beberapa saat lagi.';
                $this->breakdown = [];
                $this->totalProportionalCost = 0.0;
                $this->totalMarketCost = 0.0;

                return;
            }

            $allMaterials = collect();
        }

        $hasCatalogRecords = $allMaterials->isNotEmpty();

        $findMaterial = fn (string $slug, string $keyword, string $category): ?Material => $allMaterials->firstWhere('slug', $slug)
            ?? $allMaterials->first(
                fn (Material $m) => strtolower((string) $m->category) === $category
                    && str_contains(strtolower((string) $m->name), strtolower($keyword))
            );

        $beefMaterial = $findMaterial('daging-sapi', 'Daging Sapi', 'daging');
        $chickenMaterial = $findMaterial('daging-ayam', 'Daging Ayam', 'daging');
        $tapiokaMaterial = $findMaterial('tepung-tapioka', 'Tapioka', 'tepung');
        $probaksoMaterial = $findMaterial('tepung-probakso', 'ProBakso', 'tepung');
        $saguMaterial = $findMaterial('tepung-sagu', 'Sagu', 'tepung');
        $teriguMaterial = $findMaterial('tepung-terigu', 'Terigu', 'tepung');
        $garlicMaterial = $findMaterial('bawang-putih-kupas', 'Bawang Putih', 'bumbu');
        $saltMaterial = $findMaterial('garam-kasar', 'Garam', 'bumbu');

        $flourMaterialsMap = [
            'tapioka' => $tapiokaMaterial,
            'probakso' => $probaksoMaterial,
            'sagu' => $saguMaterial,
            'terigu' => $teriguMaterial,
        ];

        $coreSeasoningSpecs = $this->resolveCoreSeasoningSpecs($allMaterials, $hasCatalogRecords);
        $validCoreSlugs = array_column($coreSeasoningSpecs, 'slug');
        $scalarSkipped = array_filter($this->skippedCoreSpices, static fn (mixed $v): bool => is_scalar($v));
        $this->skippedCoreSpices = array_values(array_intersect(
            array_values(array_unique(array_map('strval', $scalarSkipped))),
            $validCoreSlugs
        ));
        $skippedLookup = array_flip($this->skippedCoreSpices);

        // Bersihkan extraItems hanya dari material yang sudah habis atau dihapus (seluruh kategori termasuk barang inti boleh dibeli eceran/tambahan)
        if (! empty($this->extraItems) && $hasCatalogRecords) {
            $validExtraIds = $allMaterials
                ->where('is_available', true)
                ->pluck('id')
                ->all();
            $validLookup = array_flip($validExtraIds);
            $cleanedExtras = [];
            foreach ($this->extraItems as $extraId => $qty) {
                $id = (int) $extraId;
                $safeQty = min(100, max(0, (int) $qty));
                if ($safeQty > 0 && isset($validLookup[$id])) {
                    $cleanedExtras[$id] = $safeQty;
                }
            }
            $this->extraItems = $cleanedExtras;
        }

        $isAvailable = fn (?Material $mat): bool => $mat ? (bool) $mat->is_available : ! $hasCatalogRecords;

        $this->catalogPrices = [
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

        $meatMaterial = $this->meatType === 'sapi' ? $beefMaterial : $chickenMaterial;
        $primaryFlourMaterial = $flourMaterialsMap[$this->flourType] ?? $tapiokaMaterial;
        $secondaryFlourMaterial = $flourMaterialsMap[$this->secondaryFlourType] ?? $saguMaterial;
        $isBlendFlour = $this->flourMode === 'blend' && $this->flourType !== $this->secondaryFlourType;
        [$blendPart1, $blendPart2] = $this->blendRatioParts();

        // Validasi ketersediaan stok bahan inti di kios (daging, tepung utama/kedua, serta bumbu inti yang TIDAK di-skip)
        $needsMeat = $this->startType === 'start_from_zero';
        $needsSelectedFlour = $this->startType !== 'ingredients_only' && $flourRatio > 0;
        $needsSeasonings = $this->startType !== 'ingredients_only' && $spiceScale > 0;

        if ($needsMeat && $hasCatalogRecords && (! $meatMaterial || ! $meatMaterial->is_available)) {
            $meatLabel = $meatMaterial?->name ?? ($this->meatType === 'sapi' ? 'Daging Sapi' : 'Daging Ayam');
            $this->availabilityError = "Stok {$meatLabel} sedang habis di kios hari ini. Pilih jenis daging lain atau mode Bawa Daging Sendiri.";
        } elseif ($needsSelectedFlour && $hasCatalogRecords && (! $primaryFlourMaterial || ! $primaryFlourMaterial->is_available)) {
            $flourLabel = $primaryFlourMaterial?->name ?? ('Tepung '.ucfirst($this->flourType));
            $this->availabilityError = "Stok {$flourLabel} sedang habis di kios hari ini. Silakan pilih varian tepung lain.";
        } elseif ($needsSelectedFlour && $isBlendFlour && $hasCatalogRecords && (! $secondaryFlourMaterial || ! $secondaryFlourMaterial->is_available)) {
            $secLabel = $secondaryFlourMaterial?->name ?? ('Tepung '.ucfirst($this->secondaryFlourType));
            $this->availabilityError = "Stok {$secLabel} sedang habis di kios hari ini. Silakan ganti tepung kedua atau beralih ke mode 1 Jenis Tepung.";
        } elseif ($needsSeasonings && $hasCatalogRecords) {
            foreach ($coreSeasoningSpecs as $spec) {
                if (! isset($skippedLookup[$spec['slug']]) && ! $spec['is_available']) {
                    $this->availabilityError = "Stok {$spec['name']} sedang habis di kios hari ini. Klik tombol skip pada daftar bumbu racikan jika tetap ingin memesan tanpa bahan tersebut.";
                    break;
                }
            }
        }

        // Harga per gram daging kanonik dari database dengan fallback aman jika tabel kosong
        $meatPricePerGram = $meatMaterial ? $meatMaterial->effectivePricePerGram() : ($this->meatType === 'sapi' ? 140.0 : 40.0);

        // Logika Mode Beli Bahan Saja (Bebas pilih bahan kios via extraItems tanpa wajib tepung & tanpa jasa giling)
        if ($this->startType === 'ingredients_only') {
            $this->useGrinding = false;
            $this->meatWeight = 0;

            $items = [];
            if (! empty($this->extraItems)) {
                $this->appendExtraItemsToBreakdown($items, $allMaterials);
            }

            $this->breakdown = $items;
            $this->totalProportionalCost = round((float) array_sum(array_column($items, 'proportional_cost')), 2);
            $this->totalMarketCost = round((float) array_sum(array_column($items, 'market_cost')), 2);

            return;
        }

        // Hitung biaya bahan pelengkap tambahan terlebih dulu agar diperhitungkan dalam mode anggaran
        $extraPreviewItems = [];
        if (! empty($this->extraItems)) {
            $this->appendExtraItemsToBreakdown($extraPreviewItems, $allMaterials);
        }
        $extraItemsCost = (float) array_sum(array_column($extraPreviewItems, 'market_cost'));

        $grindingRate = (float) config('services.kiosk.grinding_fee_per_kg', 15000.0);
        $isOwnMeat = ($this->startType === 'own_meat');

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
            $primaryFlourMaterial,
            $secondaryFlourMaterial,
            $activeSeasoningSpecs,
            $grindingRate,
        ): float {
            $mNeeded = round($candidateWeight * $meatRatio, 4);
            // Bulatkan total tepung ke gram bulat agar pembagian campuran 2 tepung monoton penuh & bebas 'pack hantu' akibat pecahan 0,2-0,4g
            $fNeeded = (float) round($candidateWeight * $flourRatio);

            $mCost = $isOwnMeat ? 0.0 : round($mNeeded * $meatPricePerGram, 2);

            if ($fNeeded <= 0.0) {
                $fCost = 0.0;
            } elseif ($isBlendFlour) {
                $primaryGrams = (float) round($fNeeded * ($blendPart1 / ($blendPart1 + $blendPart2)));
                $secondaryGrams = max(0.0, $fNeeded - $primaryGrams);
                $fCost = $this->simulateFlourMarketCost($this->flourType, $primaryFlourMaterial, $primaryGrams)
                    + $this->simulateFlourMarketCost($this->secondaryFlourType, $secondaryFlourMaterial, $secondaryGrams);
            } else {
                $fCost = $this->simulateFlourMarketCost($this->flourType, $primaryFlourMaterial, $fNeeded);
            }

            $seasoningCost = 0.0;
            foreach ($activeSeasoningSpecs as $spec) {
                $seasoningCost += $this->simulateCoreSeasoningMarketCost($spec, $candidateWeight, $spiceScale);
            }

            $gFee = $this->useGrinding ? round(($candidateWeight / 1000.0) * $grindingRate, 2) : 0.0;

            return round($mCost + $fCost + $seasoningCost + $gFee, 2);
        };

        // Logika Mode Anggaran (Calculate by Budget): Binary search berbasis total belanja kemasan pasar riil agar checkout tidak pernah melebihi budget
        if ($this->calculationMode === 'budget') {
            $minCoreMarketCost = $simulateCoreMarketCost(500);
            if ($minCoreMarketCost <= 0.0 && $extraItemsCost <= 0.0) {
                $this->budgetError = 'Konfigurasi harga atau rasio bahan bernilai nol sehingga target anggaran tidak dapat dihitung.';
                $this->breakdown = [];
                $this->totalProportionalCost = 0.0;
                $this->totalMarketCost = 0.0;
                $this->populateCoreSpicePreview($coreSeasoningSpecs, $skippedLookup, 500, $spiceScale);

                return;
            }

            $budgetValue = max(0.0, min(1000000000.0, $this->parseNumericInput($this->budget, 0.0)));
            $minBudget = round($minCoreMarketCost + $extraItemsCost, 2);
            $availableForCore = round($budgetValue - $extraItemsCost, 2);

            if ($budgetValue < $minBudget || $availableForCore < $minCoreMarketCost) {
                $this->budgetError = 'Anggaran Anda belum mencukupi. Minimal butuh Rp '.number_format($minBudget, 0, ',', '.').' untuk belanja kemasan pasar racikan standar 500 gram.';
                $this->breakdown = [];
                $this->totalProportionalCost = 0.0;
                $this->totalMarketCost = 0.0;
                $this->populateCoreSpicePreview($coreSeasoningSpecs, $skippedLookup, 500, $spiceScale);

                return;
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

            $this->meatWeight = $bestWeight;
        }

        $parsedWeight = $this->parseNumericInput($this->meatWeight, 500.0);
        $weight = (int) min(50000.0, max(500.0, round($parsedWeight)));
        if ($this->meatWeight !== null && $this->meatWeight !== '') {
            $this->meatWeight = $weight;
        }

        $meatNeeded = round($weight * $meatRatio, 4);
        $flourNeeded = (float) round($weight * $flourRatio);

        $meatPropCost = round($meatNeeded * $meatPricePerGram, 2);
        $meatMarketCost = $isOwnMeat ? 0.0 : $meatPropCost;

        $items = [];

        // 1. Daging Utama (menyimpan recipe_meta v2 untuk pemulihan akurat SavedRecipe)
        $items[] = [
            'material_id' => $meatMaterial?->id,
            'name' => $meatMaterial?->name ?? ($this->meatType === 'sapi' ? 'Daging Sapi' : 'Daging Ayam'),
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
                'flour_mode' => $this->flourMode,
                'flour_type' => $this->flourType,
                'secondary_flour_type' => $this->secondaryFlourType,
                'flour_blend_ratio' => $this->flourBlendRatio,
                'skipped_core_spices' => $this->skippedCoreSpices,
            ],
        ];

        // 2. Tepung Pilihan (Campur 2 Tepung atau 1 Jenis Tepung)
        $flourPreviewParts = [];
        if ($flourNeeded > 0.0) {
            if ($isBlendFlour) {
                $primaryGrams = (float) round($flourNeeded * ($blendPart1 / ($blendPart1 + $blendPart2)));
                $secondaryGrams = max(0.0, $flourNeeded - $primaryGrams);

                if ($primaryGrams > 0.0) {
                    $primaryLine = $this->buildFlourBreakdownItem($this->flourType, $primaryFlourMaterial, $primaryGrams);
                    $items[] = $primaryLine;
                    $flourPreviewParts[] = [
                        'label' => $this->flourDisplayLabel($this->flourType),
                        'grams' => $primaryGrams,
                        'packs' => (int) ($primaryLine['packs_needed'] ?? 0),
                        'package_unit' => (string) ($primaryLine['package_unit'] ?? 'Pack'),
                        'is_loose' => (bool) ($primaryLine['is_loose'] ?? false),
                    ];
                }

                if ($secondaryGrams > 0.0) {
                    $secondaryLine = $this->buildFlourBreakdownItem($this->secondaryFlourType, $secondaryFlourMaterial, $secondaryGrams);
                    $items[] = $secondaryLine;
                    $flourPreviewParts[] = [
                        'label' => $this->flourDisplayLabel($this->secondaryFlourType),
                        'grams' => $secondaryGrams,
                        'packs' => (int) ($secondaryLine['packs_needed'] ?? 0),
                        'package_unit' => (string) ($secondaryLine['package_unit'] ?? 'Pack'),
                        'is_loose' => (bool) ($secondaryLine['is_loose'] ?? false),
                    ];
                }
            } else {
                $singleLine = $this->buildFlourBreakdownItem($this->flourType, $primaryFlourMaterial, $flourNeeded);
                $items[] = $singleLine;
                $flourPreviewParts[] = [
                    'label' => $this->flourDisplayLabel($this->flourType),
                    'grams' => $flourNeeded,
                    'packs' => (int) ($singleLine['packs_needed'] ?? 0),
                    'package_unit' => (string) ($singleLine['package_unit'] ?? 'Pack'),
                    'is_loose' => (bool) ($singleLine['is_loose'] ?? false),
                ];
            }
        }

        $this->flourBlendPreview = [
            'total_grams' => $flourNeeded,
            'parts' => $flourPreviewParts,
        ];

        // 3. Bumbu & Pengikat Racikan Umum (auto-masuk, kecuali yang di-skip pembeli)
        $this->populateCoreSpicePreview($coreSeasoningSpecs, $skippedLookup, $weight, $spiceScale);
        foreach ($activeSeasoningSpecs as $spec) {
            $seasoningLine = $this->buildCoreSeasoningBreakdownItem($spec, $weight, $spiceScale);
            if ($seasoningLine !== null) {
                $items[] = $seasoningLine;
            }
        }

        // 4. Jasa Selepan (Penggilingan)
        if ($this->useGrinding) {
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

        // 5. Bahan Tambahan & Pelengkap Mangkok Kios (Opsional)
        if (! empty($extraPreviewItems)) {
            $items = array_merge($items, $extraPreviewItems);
        }

        $this->breakdown = $items;
        $this->totalProportionalCost = round((float) array_sum(array_column($items, 'proportional_cost')), 2);
        $this->totalMarketCost = round((float) array_sum(array_column($items, 'market_cost')), 2);
    }

    /**
     * Isi data pratinjau live seluruh bumbu inti (aktif maupun di-skip) untuk chip toggle Step 6.
     *
     * @param  list<array{slug: string, material: ?Material, material_id: ?int, name: string, selling_mode: string, dose_per_kg: float, pkg_weight: float, pkg_price: float, pkg_unit: string, price_per_gram: float, is_available: bool}>  $specs
     * @param  array<string, int>  $skippedLookup
     */
    protected function populateCoreSpicePreview(array $specs, array $skippedLookup, int $weightGrams, float $spiceScale): void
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

        $this->coreSpicePreview = $preview;
    }

    /**
     * Pembulatan tunai pasar ramah untuk bahan curah (kelipatan Rp 500, minimal Rp 500, bebas glitch IEEE-754).
     */
    protected function roundMarketCash(float $amount): float
    {
        $rounded = round($amount, 4);
        if ($rounded <= 0.0) {
            return 0.0;
        }

        return (float) max(500.0, ceil(round($rounded / 500.0, 6)) * 500.0);
    }

    /**
     * Tambahkan bahan pilihan pengguna ke breakdown kalkulator.
     * Kategori daging hanya diizinkan pada mode 'ingredients_only' agar tidak terhitung ganda pada mode racikan.
     *
     * @param  Collection<int, Material>|null  $materialsPool
     */
    protected function appendExtraItemsToBreakdown(array &$items, $materialsPool = null): void
    {
        $activeExtraIds = array_keys(array_filter($this->extraItems, fn ($q) => (int) $q > 0));
        if (empty($activeExtraIds)) {
            return;
        }

        $extraMaterials = $materialsPool
            ? $materialsPool
                ->whereIn('id', $activeExtraIds)
                ->where('is_available', true)
                ->keyBy('id')
            : Material::query()
                ->whereIn('id', $activeExtraIds)
                ->where('is_available', true)
                ->get()
                ->keyBy('id');

        foreach ($this->extraItems as $extraId => $qty) {
            $safeQty = min(100, max(0, (int) $qty));
            if ($safeQty > 0 && isset($extraMaterials[$extraId])) {
                $mat = $extraMaterials[$extraId];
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
                    'note' => $this->startType === 'ingredients_only' ? "Belanja Kios: {$safeQty} {$pkgUnit}" : "Bahan Pelengkap: {$safeQty} {$pkgUnit}",
                    'is_meat' => false,
                    'own_meat' => false,
                    'is_extra' => true,
                ];
            }
        }
    }

    /**
     * Buka modal checkout jika tidak ada error dan kalkulasi valid.
     */
    public function openCheckout(): void
    {
        $this->calculateEstimation();
        if (! empty($this->breakdown) && $this->totalMarketCost > 0 && empty($this->budgetError) && empty($this->availabilityError)) {
            if (empty($this->pickupTime)) {
                $this->pickupTime = CheckoutHelper::defaultPickupTime();
            }
            $this->resetConfirmedOrder();
            $this->resetErrorBag();
            $this->checkoutQuotedTotal = $this->totalMarketCost;
            $this->showCheckoutModal = true;
        }
    }

    /**
     * Tutup modal checkout dan bersihkan error bag serta state konfirmasi lama.
     */
    public function closeCheckout(): void
    {
        $this->showCheckoutModal = false;
        $this->checkoutQuotedTotal = null;
        $this->resetConfirmedOrder();
        $this->resetErrorBag();
    }

    /**
     * Bersihkan state layar konfirmasi pesanan sebelumnya.
     */
    protected function resetConfirmedOrder(): void
    {
        $this->confirmedOrderCode = null;
        $this->confirmedOrderTotal = 0.0;
        $this->confirmedPickupLabel = null;
        $this->confirmedWaUrl = null;
        $this->confirmedTrackUrl = null;
    }

    /**
     * Simpan pesanan ke database (Order & OrderItem) dan tampilkan layar konfirmasi + tautan WhatsApp.
     */
    public function processCheckout(): void
    {
        if ($this->confirmedOrderCode !== null) {
            return;
        }

        $throttleKey = 'checkout|'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('customerPhone', "Terlalu banyak pesanan dibuat dari perangkat ini. Harap tunggu {$seconds} detik.");

            return;
        }

        $this->customerPhone = CheckoutHelper::normalizePhone($this->customerPhone);

        $this->validate(
            CheckoutHelper::validationRules(),
            CheckoutHelper::validationMessages()
        );

        // Verifikasi anti-partial-checkout: pastikan seluruh bahan pilihan masih tersedia di DB
        $requestedExtraIds = array_values(array_map('intval', array_keys(array_filter($this->extraItems, fn ($q) => (int) $q > 0))));
        if ($requestedExtraIds !== []) {
            $matchedExtras = Material::query()->whereIn('id', $requestedExtraIds)->get()->keyBy('id');
            $unavailableExtras = [];
            foreach ($requestedExtraIds as $extraId) {
                $mat = $matchedExtras->get($extraId);
                if (! $mat) {
                    $unavailableExtras[] = "Bahan #{$extraId}";
                } elseif (! $mat->is_available) {
                    $unavailableExtras[] = $mat->name;
                }
            }

            if ($unavailableExtras !== []) {
                $this->calculateEstimation(freshFromDatabase: true);
                $this->addError(
                    'calculation',
                    'Sebagian bahan pelengkap baru saja habis atau tidak tersedia ('.implode(', ', $unavailableExtras).'). Rincian racikan telah diperbarui — silakan periksa ulang sebelum checkout.'
                );

                return;
            }
        }

        // Hitung ulang secara server-authoritative langsung dari DB segar (tanpa cache) agar manipulasi/stok basi diabaikan
        RateLimiter::hit($throttleKey, 60);
        $this->calculateEstimation(freshFromDatabase: true);

        if (! empty($this->availabilityError)) {
            $this->addError('calculation', $this->availabilityError);

            return;
        }

        if (empty($this->breakdown) || $this->totalMarketCost <= 0 || ! empty($this->budgetError)) {
            $this->addError('calculation', $this->budgetError ?: 'Kalkulasi racikan tidak valid.');

            return;
        }

        // Konfirmasi ulang ke pembeli jika admin baru saja mengubah harga bahan saat modal checkout terbuka
        if ($this->checkoutQuotedTotal !== null && abs($this->totalMarketCost - $this->checkoutQuotedTotal) >= 1.0) {
            $this->checkoutQuotedTotal = $this->totalMarketCost;
            $this->addError(
                'calculation',
                'Harga bahan di kios baru saja diperbarui menjadi Rp '.number_format($this->totalMarketCost, 0, ',', '.').'. Silakan periksa ulang total terbaru lalu tekan tombol simpan sekali lagi.'
            );

            return;
        }

        $effectiveWeight = $this->startType === 'ingredients_only'
            ? 0
            : max(500, min(50000, (int) round($this->parseNumericInput($this->meatWeight, 500.0))));
        $grindingRate = (float) config('services.kiosk.grinding_fee_per_kg', 15000.0);
        $grindingFee = $this->useGrinding ? round(($effectiveWeight / 1000.0) * $grindingRate, 2) : 0.0;
        $totalPrice = (float) $this->totalMarketCost;
        $persistedPreference = $this->startType === 'ingredients_only' ? 'bahan_saja' : $this->preference;

        // 1 & 2. Simpan order dan order items secara atomik dalam transaksi DB
        $order = DB::transaction(function () use ($effectiveWeight, $grindingFee, $totalPrice, $persistedPreference) {
            $order = Order::create([
                'user_id' => Auth::id(),
                'customer_name' => trim($this->customerName),
                'customer_phone' => trim($this->customerPhone),
                'pickup_at' => $this->pickupTime,
                'start_type' => $this->startType,
                'meat_weight' => $effectiveWeight,
                'preference' => $persistedPreference,
                'grinding_fee' => $grindingFee,
                'total_price' => $totalPrice,
                'status' => 'pending',
            ]);

            $now = now();
            $itemRows = [];
            foreach ($this->breakdown as $item) {
                $isPackItem = ! empty($item['is_extra']) || isset($item['qty']);
                $isPackagedCore = ! empty($item['is_packaged_core']) && ! empty($item['packs_needed']);
                $isOwnMeatItem = ! empty($item['own_meat']);

                if ($isPackagedCore) {
                    $usageGrams = (int) round((float) ($item['weight'] ?? 0));
                    $suffix = $usageGrams > 0 ? ' (pakai '.number_format($usageGrams, 0, ',', '.').'g)' : '';
                    $baseMaxLen = max(1, 150 - mb_strlen($suffix));
                    $materialName = mb_substr((string) $item['name'], 0, $baseMaxLen).$suffix;
                    $quantity = (float) $item['packs_needed'];
                    $unit = (string) ($item['package_unit'] ?? 'Pack');
                    $unitPrice = (float) ($item['package_price'] ?? 0.0);
                    $subtotal = (float) ($item['market_cost'] ?? round($quantity * $unitPrice, 2));
                } else {
                    $materialName = (string) $item['name'];
                    $quantity = $isPackItem ? (float) $item['qty'] : (float) $item['weight'];
                    $unit = $isPackItem ? (string) ($item['unit'] ?? 'Pack') : (string) ($item['unit'] ?? 'gram');
                    $unitPrice = $isOwnMeatItem
                        ? 0.0
                        : ($isPackItem
                            ? (float) ($item['unit_price'] ?? $item['market_cost'] ?? 0.0)
                            : (float) ($item['price_per_gram'] ?? 0.0));
                    $subtotal = $isOwnMeatItem
                        ? 0.0
                        : (float) ($item['market_cost'] ?? $item['cost'] ?? $item['proportional_cost'] ?? 0.0);
                }

                $itemRows[] = [
                    'order_id' => $order->id,
                    'material_id' => $item['material_id'] ?? null,
                    'material_name' => mb_substr($materialName, 0, 150),
                    'quantity' => $quantity,
                    'unit' => mb_substr($unit, 0, 30),
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($itemRows !== []) {
                OrderItem::insert($itemRows);
            }

            return $order;
        });

        // 3. Susun teks pesan WhatsApp terstruktur (termasuk info campuran tepung & catatan bumbu yang di-skip)
        $startTypeLabel = match ($this->startType) {
            'own_meat' => 'Bawa Daging Sendiri',
            'ingredients_only' => 'Beli Bahan / Pelengkap Kios (Tanpa Selepan)',
            default => 'Mulai dari Nol (Beli Semua)',
        };
        $pickupFormatted = Carbon::parse($this->pickupTime)->format('d M Y, H:i');
        $effectiveCustomRatio = max(10, min(450, (int) round($this->parseNumericInput($this->customFlourRatio, 20.0))));

        $orderCode = CheckoutHelper::formatOrderCode($order);
        $lines = [];
        $lines[] = '*PESANAN RACIKAN BAKSO - BASOKU*';
        $lines[] = '-----------------------------------';
        $lines[] = '*No. Pesanan:* '.$orderCode;
        $lines[] = '*Nama Pemesan:* '.trim($this->customerName);
        $lines[] = '*No. WhatsApp:* '.trim($this->customerPhone);
        $lines[] = '*Jadwal Ambil:* '.$pickupFormatted.' WIB';
        $lines[] = '*Mode Racikan:* '.$startTypeLabel;
        if ($this->startType !== 'ingredients_only') {
            $lines[] = '*Daging Utama:* '.ucfirst($this->meatType).' ('.number_format($effectiveWeight).' gram)';
            $lines[] = '*Tepung:* '.($this->flourMode === 'blend' ? 'Campur '.$this->activeFlourSummary(true) : $this->activeFlourSummary(false));
            $prefLabel = $this->preference === 'kustom'
                ? 'Kustom ('.$effectiveCustomRatio.'% Tepung)'
                : ucfirst($this->preference);
            $lines[] = '*Karakter:* '.$prefLabel;

            $skippedNames = collect($this->coreSpicePreview)
                ->where('is_skipped', true)
                ->pluck('name')
                ->all();
            if ($skippedNames !== []) {
                $lines[] = '*Catatan Racikan:* Tanpa '.implode(', ', $skippedNames);
            }
        } else {
            $lines[] = '*Kategori:* Belanja Bahan & Pelengkap Kios';
        }
        $lines[] = '';
        $lines[] = '*Rincian Belanja Kemasan Pasar:*';
        foreach ($this->breakdown as $item) {
            if (! empty($item['is_service'])) {
                continue;
            }
            $costFormatted = 'Rp '.number_format((float) ($item['market_cost'] ?? $item['cost'] ?? 0), 0, ',', '.');
            $pkgInfo = ! empty($item['package_info']) ? ' ['.$item['package_info'].']' : '';
            $excessInfo = ! empty($item['excess_grams']) ? " (sisa {$item['excess_grams']}g dibawa pulang)" : '';
            $lines[] = '• '.$item['name'].$pkgInfo.': '.$costFormatted.$excessInfo;
        }

        $lines[] = '';
        $lines[] = '*Jasa Selepan:* '.($this->useGrinding ? 'Rp '.number_format($grindingFee, 0, ',', '.') : 'Tanpa Selepan');
        $lines[] = '-----------------------------------';
        $lines[] = '*TOTAL BAYAR BELANJA PASAR:* Rp '.number_format($this->totalMarketCost, 0, ',', '.');
        $lines[] = '*Nilai Bahan Terpakai:* Rp '.number_format($this->totalProportionalCost, 0, ',', '.');
        $lines[] = '';
        $lines[] = 'Mohon konfirmasi pesanan ini agar bahan dapat disiapkan sebelum waktu pengambilan. Terima kasih!';

        $waNumber = (string) config('services.kiosk.wa_number', '6285122797969');
        $waText = urlencode(implode("\n", $lines));

        // 4. Tampilkan modal konfirmasi berisi kode pesanan acak #BSK-XXXXXX, tombol WA, dan tautan lacak pesanan
        $this->confirmedOrderCode = $orderCode;
        $this->confirmedOrderTotal = $totalPrice;
        $this->confirmedPickupLabel = $pickupFormatted.' WIB';
        $this->confirmedWaUrl = 'https://wa.me/'.$waNumber.'?text='.$waText;
        $this->confirmedTrackUrl = CheckoutHelper::trackOrderUrl($order);
        $this->showCheckoutModal = true;
    }

    /**
     * Buka modal penyimpanan racikan ke Laboratorium Resep.
     * Jika belum login, arahkan ke halaman masuk.
     */
    public function openSaveModal()
    {
        $this->calculateEstimation();
        if (empty($this->breakdown) || $this->totalMarketCost <= 0 || ! empty($this->availabilityError) || ! empty($this->budgetError)) {
            return;
        }

        if (! Auth::check()) {
            session()->put('calculator_draft', [
                'calculationMode' => $this->calculationMode,
                'budget' => $this->parseNumericInput($this->budget, 150000.0),
                'startType' => $this->startType,
                'meatType' => $this->meatType,
                'meatWeight' => $this->startType === 'ingredients_only' ? 0 : (int) round($this->parseNumericInput($this->meatWeight, 500.0)),
                'flourMode' => $this->flourMode,
                'flourType' => $this->flourType,
                'secondaryFlourType' => $this->secondaryFlourType,
                'flourBlendRatio' => $this->flourBlendRatio,
                'preference' => $this->preference,
                'customFlourRatio' => (int) round($this->parseNumericInput($this->customFlourRatio, 20.0)),
                'useGrinding' => $this->useGrinding,
                'skippedCoreSpices' => $this->skippedCoreSpices,
                'extraItems' => $this->extraItems,
            ]);

            return $this->redirect('/masuk', navigate: true);
        }

        $this->recipeName = $this->defaultRecipeName();
        $this->resetErrorBag();
        $this->showSaveModal = true;
    }

    /**
     * Tutup modal simpan racikan.
     */
    public function closeSaveModal()
    {
        $this->showSaveModal = false;
        $this->recipeName = '';
        $this->resetErrorBag();
    }

    /**
     * Simpan racikan ke basis data saved_recipes milik pengguna (tervalidasi, dihitung ulang, & rate-limited).
     */
    public function saveRecipe()
    {
        if (! Auth::check()) {
            return $this->redirect('/masuk', navigate: true);
        }

        $throttleKey = 'save-recipe|'.Auth::id();
        if (RateLimiter::tooManyAttempts($throttleKey, 20)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('recipeName', "Terlalu banyak percobaan simpan racikan. Harap tunggu {$seconds} detik.");

            return;
        }

        $this->validate([
            'recipeName' => ['required', 'string', 'max:100'],
        ], [
            'recipeName.required' => 'Nama racikan wajib diisi.',
            'recipeName.max' => 'Nama racikan maksimal 100 karakter.',
        ]);

        // Hitung ulang secara server-authoritative sebelum menyimpan
        $this->calculateEstimation();

        if (empty($this->breakdown) || $this->totalMarketCost <= 0 || ! empty($this->availabilityError) || ! empty($this->budgetError)) {
            $this->addError('recipeName', $this->availabilityError ?: ($this->budgetError ?: 'Racikan belum valid untuk disimpan.'));

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $effectiveWeight = $this->startType === 'ingredients_only'
            ? 0
            : max(500, min(50000, (int) round($this->parseNumericInput($this->meatWeight, 500.0))));
        $persistedPreference = $this->startType === 'ingredients_only' ? 'bahan_saja' : $this->preference;

        SavedRecipe::create([
            'user_id' => Auth::id(),
            'name' => trim($this->recipeName),
            'meat_weight' => $effectiveWeight,
            'start_type' => $this->startType,
            'preference' => $persistedPreference,
            'recipe_details' => $this->breakdown,
            'estimated_total' => $this->totalProportionalCost,
        ]);

        $this->showSaveModal = false;
        $this->recipeName = '';

        session()->flash('success_save', 'Racikan berhasil disimpan ke Laboratorium Resep Anda!');
    }

    public function render()
    {
        return view('livewire.recipe-calculator');
    }
}
