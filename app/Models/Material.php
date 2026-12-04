<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Material extends Model
{
    use HasFactory, SoftDeletes;

    public const CACHE_KEY = 'basoku.materials.all';

    /**
     * Slug struktural wajib (daging & tepung) yang selalu berstatus Inti Sistem dan tidak bisa dilepas/dihapus.
     *
     * @var list<string>
     */
    public const STRUCTURAL_CORE_SLUGS = [
        'daging-sapi',
        'daging-ayam',
        'tepung-tapioka',
        'tepung-probakso',
        'tepung-terigu',
        'tepung-sagu',
    ];

    /**
     * Urutan prioritas bumbu & pengikat inti bawaan racikan umum pasar.
     *
     * @var list<string>
     */
    public const DEFAULT_SEASONING_SLUGS = [
        'bawang-putih-kupas',
        'bawang-merah-goreng',
        'garam-kasar',
        'micin-sasa',
        'penyedap-masako',
        'merica-bubuk-sachet',
        'telur-ayam',
    ];

    /**
     * Daftar lengkap slug inti bawaan (struktural + 7 bumbu racikan umum).
     *
     * @var list<string>
     */
    public const CORE_SLUGS = [
        'daging-sapi',
        'daging-ayam',
        'tepung-tapioka',
        'tepung-probakso',
        'tepung-terigu',
        'tepung-sagu',
        'bawang-putih-kupas',
        'bawang-merah-goreng',
        'garam-kasar',
        'micin-sasa',
        'penyedap-masako',
        'merica-bubuk-sachet',
        'telur-ayam',
    ];

    /**
     * Daftar slug pelengkap penyajian/kuah mangkok bakso agar mudah dikelompokkan di UI.
     *
     * @var list<string>
     */
    public const SERVING_COMPLEMENT_SLUGS = [
        'mie-soun-putih-standar',
        'mie-soun-putih-besar',
        'saos-bakso',
        'kecap-manis',
        'daun-seledri',
        'bawang-merah-goreng',
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'materials';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'category',
        'selling_mode',
        'unit',
        'package_unit',
        'package_weight',
        'package_price',
        'price',
        'is_available',
        'is_core',
        'core_dose_per_kg',
        'core_note',
    ];

    protected static function booted(): void
    {
        static::creating(function (Material $material): void {
            if (empty($material->slug)) {
                $material->slug = self::generateUniqueSlug((string) $material->name);
            }
        });

        static::saved(fn (): null => self::clearCache());
        static::deleted(fn (): null => self::clearCache());
        static::restored(fn (): null => self::clearCache());
    }

    /**
     * Ambil seluruh data bahan langsung dari database tanpa melalui cache (untuk verifikasi stok/harga saat checkout).
     *
     * @return EloquentCollection<int, Material>
     */
    public static function freshAll(): EloquentCollection
    {
        return self::query()->orderBy('name')->get();
    }

    /**
     * Ambil seluruh data bahan dengan cache + memoization per-request dan fallback aman langsung ke DB bila cache bermasalah.
     *
     * @return EloquentCollection<int, Material>
     */
    public static function cachedAll(): EloquentCollection
    {
        $cached = null;

        try {
            $cached = Cache::memo()->get(self::CACHE_KEY);
        } catch (\Throwable) {
            return self::freshAll();
        }

        if (is_array($cached)) {
            return self::hydrate($cached);
        }

        if ($cached !== null) {
            self::clearCache();
        }

        $materials = self::freshAll();

        try {
            Cache::memo()->put(
                self::CACHE_KEY,
                $materials->map(fn (self $material): array => $material->getAttributes())->all(),
                now()->addMinutes(10)
            );
        } catch (\Throwable) {
            // Abaikan kegagalan penulisan cache agar query DB tetap mengembalikan data sah
        }

        return $materials;
    }

    /**
     * Bersihkan cache daftar bahan baku pada store maupun memoization per-request.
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
     * Apakah bahan ini adalah bahan struktural wajib (2 daging + 4 tepung) yang tidak bisa dilepas dari status Inti.
     */
    public function isStructuralCoreMaterial(): bool
    {
        return in_array((string) $this->slug, self::STRUCTURAL_CORE_SLUGS, true);
    }

    /**
     * Apakah bahan ini berstatus Inti sesuai pengaturan admin (tidak dikunci permanen).
     */
    public function isCoreMaterial(): bool
    {
        return (bool) ($this->is_core ?? false);
    }

    /**
     * Apakah bahan ini termasuk bumbu/pengikat/penyedap inti yang otomatis masuk di racikan umum (dan bisa di-skip).
     */
    public function isCoreSeasoningMaterial(): bool
    {
        if (in_array(strtolower((string) $this->category), ['daging', 'tepung'], true)) {
            return false;
        }

        return (bool) ($this->is_core ?? false);
    }

    /**
     * Keterangan singkat di bawah nama bahan pada panel admin saat status Inti aktif (custom opsional atau otomatis).
     */
    public function displayCoreNote(): ?string
    {
        if (! $this->isCoreMaterial()) {
            return null;
        }

        $custom = trim((string) ($this->core_note ?? ''));
        if ($custom !== '') {
            return $custom;
        }

        if ($this->isCoreSeasoningMaterial()) {
            $doseVal = $this->effectiveCoreDosePerKg();
            $doseFormatted = ((float) ((int) $doseVal) === $doseVal)
                ? number_format($doseVal, 0, ',', '.')
                : number_format($doseVal, 1, ',', '.');
            $doseUnitLabel = $this->isUnitBased()
                ? strtolower($this->effectivePackageUnit())
                : 'g';

            return "Auto-racikan • {$doseFormatted} {$doseUnitLabel}/kg daging";
        }

        return null;
    }

    /**
     * Apakah bahan ini termasuk pelengkap penyajian/kuah mangkok bakso (mie soun, saos, kecap, seledri, bawang goreng).
     */
    public function isServingComplement(): bool
    {
        return in_array((string) $this->slug, self::SERVING_COMPLEMENT_SLUGS, true);
    }

    /**
     * Takaran acuan per 1 kg daging (gram untuk curah/kemasan, atau jumlah satuan untuk eceran satuan).
     */
    public function effectiveCoreDosePerKg(): float
    {
        $configured = (float) ($this->core_dose_per_kg ?? 0);
        if ($configured > 0) {
            return $configured;
        }

        return match ((string) $this->slug) {
            'bawang-putih-kupas', 'bawang-merah-goreng' => 30.0,
            'garam-kasar' => 20.0,
            'penyedap-masako' => 2.0,
            'micin-sasa', 'merica-bubuk-sachet', 'telur-ayam' => 1.0,
            default => $this->isUnitBased() ? 1.0 : 20.0,
        };
    }

    /**
     * Hasilkan slug unik berbasis nama bahan baku.
     */
    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim($name)) ?: 'bahan-kios';
        $candidate = $base;
        $suffix = 2;

        while (
            self::withTrashed()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Apakah bahan dijual timbang bebas / curah (bisa beli pas sesuai takaran resep).
     */
    public function isLoose(): bool
    {
        return ($this->selling_mode ?? 'kemasan') === 'curah';
    }

    /**
     * Apakah bahan wajib dibeli dalam kelipatan kemasan utuh (pack/bungkus segel).
     */
    public function isPackaged(): bool
    {
        return ($this->selling_mode ?? 'kemasan') === 'kemasan';
    }

    /**
     * Apakah bahan dijual per satuan bijian/sachet (telur, merica sachet, sobaso, masako).
     */
    public function isUnitBased(): bool
    {
        return ($this->selling_mode ?? 'kemasan') === 'satuan';
    }

    /**
     * Label ramah bahasa Indonesia untuk mode jual bahan di pasar.
     */
    public function sellingModeLabel(): string
    {
        return match ($this->selling_mode ?? 'kemasan') {
            'curah' => 'Timbang Bebas',
            'satuan' => 'Eceran Satuan',
            default => 'Kemasan Utuh',
        };
    }

    /**
     * Harga jual kanonik per 1 kemasan/satuan/kg acuan untuk tampilan katalog dan checkout.
     *
     * @param  float  $fallbackWeight  Berat kemasan fallback (gram) bila package_weight kosong pada bahan non-satuan.
     */
    public function effectivePackagePrice(float $fallbackWeight = 1.0): float
    {
        $pkgPrice = (float) ($this->package_price ?? 0);
        if ($pkgPrice > 0) {
            return $pkgPrice;
        }

        $basePrice = max(0.0, (float) ($this->price ?? 0));
        if ($this->isUnitBased()) {
            return $basePrice;
        }

        $pkgWeight = (float) ($this->package_weight ?? 0);
        if ($pkgWeight > 0) {
            return round($basePrice * $pkgWeight, 2);
        }

        if (strtolower((string) $this->unit) === 'kg') {
            return round($basePrice * 1000.0, 2);
        }

        return round($basePrice * max(1.0, $fallbackWeight), 2);
    }

    /**
     * Harga dasar kanonik per 1 gram bahan (aman untuk mode curah, kemasan, maupun satuan).
     */
    public function effectivePricePerGram(): float
    {
        $pkgWeight = (float) ($this->package_weight ?? 0);

        if ($this->isUnitBased()) {
            $unitPrice = $this->effectivePackagePrice();

            return $pkgWeight > 0 ? round($unitPrice / $pkgWeight, 4) : $unitPrice;
        }

        $basePrice = (float) ($this->price ?? 0);
        if ($basePrice > 0) {
            return $basePrice;
        }

        $pkgPrice = (float) ($this->package_price ?? 0);
        if ($pkgPrice > 0 && $pkgWeight > 0) {
            return round($pkgPrice / $pkgWeight, 4);
        }

        return 0.0;
    }

    /**
     * Berat kemasan efektif dalam gram dengan fallback positif aman.
     */
    public function effectivePackageWeight(float $fallback = 1.0): float
    {
        $weight = (float) ($this->package_weight ?? 0);

        return $weight > 0 ? $weight : max(1.0, $fallback);
    }

    /**
     * Label satuan kemasan efektif (tidak pernah kosong).
     */
    public function effectivePackageUnit(): string
    {
        $unit = trim((string) ($this->package_unit ?: $this->unit ?: 'Pack'));

        return $unit !== '' ? $unit : 'Pack';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'package_weight' => 'decimal:2',
            'package_price' => 'decimal:2',
            'price' => 'decimal:2',
            'is_available' => 'boolean',
            'is_core' => 'boolean',
            'core_dose_per_kg' => 'decimal:2',
        ];
    }

    /**
     * Get the order items associated with this material.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
