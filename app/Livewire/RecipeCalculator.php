<?php

namespace App\Livewire;

use App\Models\Material;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RecipeFormula;
use App\Models\SavedRecipe;
use App\Services\RecipeCalculationService;
use App\Support\CheckoutHelper;
use App\Support\WhatsAppOrderFormatter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class RecipeCalculator extends Component
{
    /** @var list<string> */
    public const VALID_FLOUR_KEYS = RecipeCalculationService::VALID_FLOUR_KEYS;

    /** @var list<string> */
    public const VALID_BLEND_RATIOS = RecipeCalculationService::VALID_BLEND_RATIOS;

    /** Apakah komponen disematkan di beranda (mengatur heading H2 vs H1) */
    public bool $embedded = false;

    /** Mode kalkulasi: 'weight' (berdasarkan berat) atau 'budget' (berdasarkan anggaran) */
    public string $calculationMode = 'weight';

    /** Nilai anggaran dalam rupiah (default Rp 150.000 diisi di mount() agar tidak reset saat dikosongkan) */
    public int|float|string|null $budget = null;

    /** Pesan kesalahan jika anggaran tidak mencukupi standar minimum 500g */
    public ?string $budgetError = null;

    /** Pesan peringatan jika bahan inti yang dipilih sedang habis di kios */
    public ?string $availabilityError = null;

    /** Daftar harga & status ketersediaan bahan aktif dari database untuk tampilan UI */
    #[Locked]
    public array $catalogPrices = [];

    /** Mode racikan: 'start_from_zero', 'own_meat', atau 'ingredients_only' */
    public string $startType = 'start_from_zero';

    /** Jenis daging utama: 'sapi' atau 'ayam' */
    public string $meatType = 'sapi';

    /** Berat daging dalam gram (default 1.000g / 1 kg diisi di mount(); minimal 500g; toleran input string/kosong) */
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
    public bool $isSimulation = true;

    /** Nama formula aktif */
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

    /** Total pasar & berat daging yang dilihat pembeli saat modal checkout dibuka (deteksi perubahan harga/berat di tengah checkout) */
    #[Locked]
    public ?float $checkoutQuotedTotal = null;

    #[Locked]
    public ?int $checkoutQuotedMeatWeight = null;

    /** Kunci idempotensi per sesi modal checkout (anti pesanan ganda pada klik cepat / retry jaringan) */
    #[Locked]
    public ?string $checkoutIdempotencyKey = null;

    /** State modal simpan racikan ke laboratorium saya */
    public bool $showSaveModal = false;

    public string $recipeName = '';

    /** Bahan tambahan & bumbu pelengkap [material_id => qty] */
    #[Locked]
    public array $extraItems = [];

    protected function calculationService(): RecipeCalculationService
    {
        return app(RecipeCalculationService::class);
    }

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

        $this->sellerWaNumber = CheckoutHelper::kioskWhatsAppDigits();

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
                    ? (in_array($saved->preference, ['bahan_saja', 'belanja_katalog'], true) ? 'kustom' : $saved->preference)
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
                $this->skippedCoreSpices = array_values(array_filter(array_map('strval', $draft['skippedCoreSpices'])));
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
        $ids = array_values(array_filter(array_map('intval', array_keys($selectedMaterials)), fn (int $id): bool => $id > 0));
        if (empty($ids)) {
            return;
        }

        $service = $this->calculationService();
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
                $flourKey = $service->detectFlourTypeFromName((string) $entry['material']->name);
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
                $this->flourBlendRatio = $service->inferClosestBlendRatio((float) $grams[0], (float) $grams[1]);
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
     * Pulihkan parameter racikan lengkap dari JSON resep tersimpan, termasuk pemberitahuan eksplisit
     * apabila sebagian bahan tambahan/pelengkap pada resep lama kini sudah dihapus atau sedang habis.
     */
    protected function restoreDetailsFromSavedRecipe(SavedRecipe $saved): void
    {
        $details = $saved->recipe_details;
        if (! is_array($details) || empty($details)) {
            return;
        }

        $service = $this->calculationService();
        $hasGrinding = false;
        $restoredExtras = [];
        $restoredExtraNames = [];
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
                    $this->skippedCoreSpices = array_values(array_filter(array_map('strval', $meta['skipped_core_spices'])));
                }
                $metaRestored = true;
            }

            $name = strtolower((string) ($item['name'] ?? ''));

            if (! empty($item['is_extra']) && ! empty($item['material_id'])) {
                $matId = (int) $item['material_id'];
                $qty = min(100, max(0, isset($item['qty']) ? (int) $item['qty'] : 1));
                if ($qty > 0) {
                    $restoredExtras[$matId] = $qty;
                    $restoredExtraNames[$matId] = trim((string) ($item['name'] ?? "Bahan #{$matId}"));
                }

                continue;
            }

            if (! empty($item['is_meat']) || str_contains($name, 'daging')) {
                $this->meatType = str_contains($name, 'ayam') ? 'ayam' : 'sapi';

                continue;
            }

            $detectedFlourKey = $service->detectFlourTypeFromName($name);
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
                    $matId = (int) $item['material_id'];
                    $restoredExtras[$matId] = $packs;
                    $restoredExtraNames[$matId] = trim((string) ($item['name'] ?? "Bahan #{$matId}"));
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
                        $restoredExtraNames[$legacyMaterial->id] = (string) $legacyMaterial->name;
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
                $this->flourBlendRatio = $service->inferClosestBlendRatio($foundCoreFlours[0]['grams'], $foundCoreFlours[1]['grams']);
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
            $availableIds = Material::cachedAll()
                ->whereIn('id', array_keys($restoredExtras))
                ->where('is_available', true)
                ->pluck('id')
                ->all();
            $availableLookup = array_flip($availableIds);

            $missingNames = [];
            foreach ($restoredExtras as $matId => $_qty) {
                if (! isset($availableLookup[$matId])) {
                    $missingNames[] = $restoredExtraNames[$matId] ?? "Bahan #{$matId}";
                }
            }

            if ($missingNames !== []) {
                session()->flash(
                    'calculator_notice',
                    'Sebagian bahan pada racikan tersimpan ini sudah tidak tersedia atau dihapus kios ('.implode(', ', $missingNames).') sehingga otomatis dilewati dari rincian.'
                );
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
     * Ringkasan label tepung aktif (mis. "Tapioka + Sagu (1:1)" atau "Tapioka").
     */
    public function activeFlourSummary(bool $withRatio = false): string
    {
        $service = $this->calculationService();

        if ($this->flourMode === 'blend' && $this->flourType !== $this->secondaryFlourType) {
            $base = $service->flourDisplayLabel($this->flourType).' + '.$service->flourDisplayLabel($this->secondaryFlourType);

            return $withRatio ? "{$base} ({$this->flourBlendRatio})" : $base;
        }

        return $service->flourDisplayLabel($this->flourType);
    }

    /**
     * Nama bawaan racikan untuk modal Simpan Racikan dan pemulihan draft pasca-login.
     */
    protected function defaultRecipeName(): string
    {
        if ($this->startType === 'ingredients_only') {
            return 'Belanja Bahan Kios ('.count($this->breakdown).' Item)';
        }

        $service = $this->calculationService();
        $effectiveCustomRatio = max(10, min(450, (int) round($service->parseNumericInput($this->customFlourRatio, 20.0))));
        $effectiveWeight = max(500, min(50000, (int) round($service->parseNumericInput($this->meatWeight, 500.0))));
        $prefLabel = $this->preference === 'kustom'
            ? 'Kustom '.$effectiveCustomRatio.'%'
            : ucfirst($this->preference);

        return 'Racikan '.ucfirst($this->meatType).' '.$prefLabel.' ('.$effectiveWeight.'g)';
    }

    /**
     * Hitung estimasi racikan menggunakan RecipeCalculationService (stateless & teruji unit).
     */
    public function calculateEstimation(bool $freshFromDatabase = false): void
    {
        $formula = null;
        if ($this->preference !== 'kustom') {
            try {
                $formula = $freshFromDatabase
                    ? RecipeFormula::query()->where('code', $this->preference)->first()
                    : RecipeFormula::cachedAll()->firstWhere('code', $this->preference);
            } catch (\Throwable $e) {
                Log::error('RecipeCalculator gagal memuat formula rasio dari database.', [
                    'preference' => $this->preference,
                    'error' => $e->getMessage(),
                ]);
            }
        }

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

        $grindingRate = (float) config('services.kiosk.grinding_fee_per_kg', 15000.0);

        $result = $this->calculationService()->calculate([
            'calculationMode' => $this->calculationMode,
            'budget' => $this->budget,
            'startType' => $this->startType,
            'meatType' => $this->meatType,
            'meatWeight' => $this->meatWeight,
            'flourMode' => $this->flourMode,
            'flourType' => $this->flourType,
            'secondaryFlourType' => $this->secondaryFlourType,
            'flourBlendRatio' => $this->flourBlendRatio,
            'preference' => $this->preference,
            'customFlourRatio' => $this->customFlourRatio,
            'useGrinding' => $this->useGrinding,
            'skippedCoreSpices' => $this->skippedCoreSpices,
            'extraItems' => $this->extraItems,
        ], $allMaterials, $formula, $grindingRate);

        $this->calculationMode = $result['calculationMode'];
        $this->startType = $result['startType'];
        $this->meatType = $result['meatType'];
        $this->meatWeight = $result['meatWeight'];
        $this->flourMode = $result['flourMode'];
        $this->flourType = $result['flourType'];
        $this->secondaryFlourType = $result['secondaryFlourType'];
        $this->flourBlendRatio = $result['flourBlendRatio'];
        $this->preference = $result['preference'];
        $this->customFlourRatio = $result['customFlourRatio'];
        $this->useGrinding = $result['useGrinding'];
        $this->skippedCoreSpices = $result['skippedCoreSpices'];
        $this->extraItems = $result['extraItems'];
        $this->isSimulation = $result['isSimulation'];
        $this->formulaName = $result['formulaName'];
        $this->catalogPrices = $result['catalogPrices'];
        $this->availabilityError = $result['availabilityError'];
        $this->budgetError = $result['budgetError'];
        $this->coreSpicePreview = $result['coreSpicePreview'];
        $this->flourBlendPreview = $result['flourBlendPreview'];
        $this->breakdown = $result['breakdown'];
        $this->totalProportionalCost = $result['totalProportionalCost'];
        $this->totalMarketCost = $result['totalMarketCost'];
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
            $service = $this->calculationService();
            $this->checkoutQuotedTotal = $this->totalMarketCost;
            $this->checkoutQuotedMeatWeight = $this->startType === 'ingredients_only'
                ? 0
                : max(500, min(50000, (int) round($service->parseNumericInput($this->meatWeight, 500.0))));
            $this->checkoutIdempotencyKey = (string) Str::uuid();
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
        $this->checkoutQuotedMeatWeight = null;
        $this->checkoutIdempotencyKey = null;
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

        $idempotencyKey = is_string($this->checkoutIdempotencyKey) ? trim($this->checkoutIdempotencyKey) : '';
        if (! $this->showCheckoutModal || $idempotencyKey === '') {
            $this->addError('calculation', 'Sesi konfirmasi pesanan belum siap. Silakan buka kembali ringkasan pesanan.');

            return;
        }

        $lock = null;

        try {
            $lock = Cache::lock("basoku.checkout.lock.{$idempotencyKey}", 15);
            if (! $lock->get()) {
                $this->addError('calculation', 'Pesanan Anda sedang diproses. Mohon tunggu sebentar tanpa menekan tombol ulang.');

                return;
            }

            $doneCacheKey = "basoku.checkout.done.{$idempotencyKey}";
            $existingConfirmation = Cache::get($doneCacheKey);
            if (is_array($existingConfirmation) && ! empty($existingConfirmation['code'])) {
                $this->confirmedOrderCode = (string) $existingConfirmation['code'];
                $this->confirmedOrderTotal = (float) ($existingConfirmation['total'] ?? 0.0);
                $this->confirmedPickupLabel = isset($existingConfirmation['pickup_label']) ? (string) $existingConfirmation['pickup_label'] : null;
                $this->confirmedWaUrl = isset($existingConfirmation['wa_url']) ? (string) $existingConfirmation['wa_url'] : null;
                $this->confirmedTrackUrl = isset($existingConfirmation['track_url']) ? (string) $existingConfirmation['track_url'] : null;
                $this->showCheckoutModal = true;
                $lock->release();

                return;
            }
        } catch (\Throwable $e) {
            Log::warning('BASOKU checkout idempotency lock unavailable', [
                'message' => $e->getMessage(),
            ]);
            $lock = null;
        }

        try {
            $this->executeCheckoutSubmission($idempotencyKey);
        } finally {
            try {
                $lock?->release();
            } catch (\Throwable) {
                // Abaikan error pelepasan lock agar respon tetap bersih
            }
        }
    }

    protected function executeCheckoutSubmission(string $idempotencyKey): void
    {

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
        $requestedExtraIds = array_values(array_map('intval', array_keys(array_filter($this->extraItems, fn ($q): bool => (int) $q > 0))));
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

        // Hitung ulang secara server-authoritative langsung dari DB segar (tanpa cache)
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

        $service = $this->calculationService();
        $effectiveWeight = $this->startType === 'ingredients_only'
            ? 0
            : max(500, min(50000, (int) round($service->parseNumericInput($this->meatWeight, 500.0))));

        // Konfirmasi ulang ke pembeli jika admin baru saja mengubah harga bahan atau berat daging mode Anggaran ikut berubah
        $priceChanged = $this->checkoutQuotedTotal !== null && abs($this->totalMarketCost - $this->checkoutQuotedTotal) >= 1.0;
        $weightChanged = $this->checkoutQuotedMeatWeight !== null && $effectiveWeight !== $this->checkoutQuotedMeatWeight;
        if ($priceChanged || $weightChanged) {
            $this->checkoutQuotedTotal = $this->totalMarketCost;
            $this->checkoutQuotedMeatWeight = $effectiveWeight;
            $detail = $weightChanged
                ? 'Rincian racikan baru saja berubah akibat pembaruan harga kios (berat daging menjadi '.number_format($effectiveWeight, 0, ',', '.').'g, total Rp '.number_format($this->totalMarketCost, 0, ',', '.').').'
                : 'Harga bahan di kios baru saja diperbarui menjadi Rp '.number_format($this->totalMarketCost, 0, ',', '.').'.';
            $this->addError(
                'calculation',
                $detail.' Silakan periksa ulang rincian terbaru lalu tekan tombol simpan sekali lagi.'
            );

            return;
        }

        $grindingRate = (float) config('services.kiosk.grinding_fee_per_kg', 15000.0);
        $grindingFee = $this->useGrinding ? round(($effectiveWeight / 1000.0) * $grindingRate, 2) : 0.0;
        $totalPrice = (float) $this->totalMarketCost;
        $persistedPreference = $this->startType === 'ingredients_only' ? 'bahan_saja' : $this->preference;

        // 1 & 2. Simpan order dan order items secara atomik dalam transaksi DB
        $order = DB::transaction(function () use ($effectiveWeight, $grindingFee, $totalPrice, $persistedPreference): Order {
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

        // Catat ID pesanan tamu di session pemesan untuk pelacakan instan & klaim akun otomatis yang bebas IDOR
        if (! Auth::check()) {
            CheckoutHelper::rememberGuestOrderInSession($order->id);
        }

        // 3. Susun URL WhatsApp terstruktur via WhatsAppOrderFormatter
        $orderCode = CheckoutHelper::formatOrderCode($order);
        $pickupFormatted = Carbon::parse($this->pickupTime)->format('d M Y, H:i');
        $effectiveCustomRatio = max(10, min(450, (int) round($service->parseNumericInput($this->customFlourRatio, 20.0))));
        $skippedNames = collect($this->coreSpicePreview)
            ->where('is_skipped', true)
            ->pluck('name')
            ->values()
            ->all();

        $waUrl = WhatsAppOrderFormatter::buildOrderUrl([
            'order_code' => $orderCode,
            'customer_name' => $this->customerName,
            'customer_phone' => $this->customerPhone,
            'pickup_time' => $this->pickupTime,
            'start_type' => $this->startType,
            'meat_type' => $this->meatType,
            'effective_weight' => $effectiveWeight,
            'flour_mode' => $this->flourMode,
            'flour_summary' => $this->activeFlourSummary($this->flourMode === 'blend'),
            'preference' => $this->preference,
            'effective_custom_ratio' => $effectiveCustomRatio,
            'skipped_spice_names' => $skippedNames,
            'breakdown' => $this->breakdown,
            'use_grinding' => $this->useGrinding,
            'grinding_fee' => $grindingFee,
            'total_market_cost' => $this->totalMarketCost,
            'total_proportional_cost' => $this->totalProportionalCost,
        ]);

        // 4. Tampilkan modal konfirmasi berisi kode pesanan acak #BSK-XXXXXX, tombol WA, dan tautan lacak pesanan
        $this->confirmedOrderCode = $orderCode;
        $this->confirmedOrderTotal = $totalPrice;
        $this->confirmedPickupLabel = $pickupFormatted.' WIB';
        $this->confirmedWaUrl = $waUrl;
        $this->confirmedTrackUrl = CheckoutHelper::trackOrderUrl($order);
        $this->showCheckoutModal = true;

        if ($idempotencyKey !== '') {
            try {
                Cache::put("basoku.checkout.done.{$idempotencyKey}", [
                    'code' => $this->confirmedOrderCode,
                    'total' => $this->confirmedOrderTotal,
                    'pickup_label' => $this->confirmedPickupLabel,
                    'wa_url' => $this->confirmedWaUrl,
                    'track_url' => $this->confirmedTrackUrl,
                ], now()->addMinutes(10));
            } catch (\Throwable $e) {
                Log::warning('BASOKU checkout confirmation cache write failed', [
                    'message' => $e->getMessage(),
                ]);
            }
        }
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

        $service = $this->calculationService();

        if (! Auth::check()) {
            session()->put('calculator_draft', [
                'calculationMode' => $this->calculationMode,
                'budget' => $service->parseNumericInput($this->budget, 150000.0),
                'startType' => $this->startType,
                'meatType' => $this->meatType,
                'meatWeight' => $this->startType === 'ingredients_only' ? 0 : (int) round($service->parseNumericInput($this->meatWeight, 500.0)),
                'flourMode' => $this->flourMode,
                'flourType' => $this->flourType,
                'secondaryFlourType' => $this->secondaryFlourType,
                'flourBlendRatio' => $this->flourBlendRatio,
                'preference' => $this->preference,
                'customFlourRatio' => (int) round($service->parseNumericInput($this->customFlourRatio, 20.0)),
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
    public function closeSaveModal(): void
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

        $service = $this->calculationService();
        $effectiveWeight = $this->startType === 'ingredients_only'
            ? 0
            : max(500, min(50000, (int) round($service->parseNumericInput($this->meatWeight, 500.0))));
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
