<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Alfabet aman untuk kode pelacakan acak (tanpa karakter ambigu 0/O/1/I).
     */
    public const TRACKING_ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    /**
     * Peta alias status kanonik Inggris & legacy Indonesia sebagai satu sumber kebenaran.
     *
     * @var array<string, list<string>>
     */
    public const STATUS_ALIASES = [
        'pending' => ['pending', 'menunggu'],
        'processing' => ['processing', 'diproses'],
        'completed' => ['completed', 'selesai'],
        'cancelled' => ['cancelled', 'batal', 'dibatalkan'],
    ];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'orders';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tracking_code',
        'user_id',
        'customer_name',
        'customer_phone',
        'pickup_at',
        'start_type',
        'meat_weight',
        'preference',
        'grinding_fee',
        'total_price',
        'status',
        'cancelled_by',
        'cancelled_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            if (empty($order->tracking_code)) {
                $order->tracking_code = self::generateUniqueTrackingCode();
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pickup_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'meat_weight' => 'decimal:3',
            'grinding_fee' => 'decimal:2',
            'total_price' => 'decimal:2',
        ];
    }

    /**
     * Otomatis normalisasi kolom status saat disimpan agar index SQL tetap sargable & bersih.
     */
    protected function status(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): string => self::normalizeStatus($value),
        );
    }

    /**
     * Hasilkan kode pelacakan acak non-berurutan yang unik (mis. BSK-7K9M2P).
     */
    public static function generateUniqueTrackingCode(): string
    {
        $alphabet = self::TRACKING_ALPHABET;
        $maxIndex = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }

            $candidate = 'BSK-'.$suffix;
            if (! self::withTrashed()->where('tracking_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return 'BSK-'.strtoupper(bin2hex(random_bytes(4)));
    }

    /**
     * Format kode tampilan pesanan (#BSK-7K9M2P untuk pesanan baru, atau fallback #BSK-00001 untuk data legacy).
     */
    public function orderCode(): string
    {
        if (is_string($this->tracking_code) && trim($this->tracking_code) !== '') {
            return '#'.ltrim(strtoupper(trim($this->tracking_code)), '#');
        }

        return '#BSK-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Get the user that placed the order (optional).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the items in the order.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Cek apakah pesanan memakai mode bawa daging sendiri (mendukung 'own_meat' dan legacy 'bring_own_meat').
     */
    public function isOwnMeat(): bool
    {
        return in_array((string) $this->start_type, ['own_meat', 'bring_own_meat'], true);
    }

    /**
     * Cek apakah status pesanan masih aktif (menunggu atau sedang diproses).
     */
    public function isActiveStatus(): bool
    {
        return in_array(self::normalizeStatus($this->status), ['pending', 'processing'], true);
    }

    /**
     * Cek apakah status pesanan sudah dibatalkan (mendukung alias Inggris/Indonesia).
     */
    public function isCancelled(): bool
    {
        return self::normalizeStatus($this->status) === 'cancelled';
    }

    /**
     * Cek apakah pesanan dibatalkan langsung oleh pembeli (terkunci permanen terhadap perubahan status admin).
     */
    public function isCancelledByCustomer(): bool
    {
        return $this->isCancelled() && $this->cancelled_by === 'customer';
    }

    /**
     * Cek apakah pesanan dibatalkan oleh pihak admin/kios.
     */
    public function isCancelledByAdmin(): bool
    {
        return $this->isCancelled() && $this->cancelled_by === 'admin';
    }

    /**
     * Label status pembatalan yang membedakan pembatalan dari pembeli vs kios.
     */
    public function cancellationActorLabel(bool $forCustomer = false): string
    {
        return match ($this->cancelled_by) {
            'customer' => $forCustomer ? 'Pesanan Dibatalkan oleh Anda' : 'Dibatalkan Pembeli',
            'admin' => $forCustomer ? 'Pesanan Dibatalkan oleh Kios' : 'Dibatalkan Kios',
            default => $forCustomer ? 'Pesanan Dibatalkan' : 'Dibatalkan',
        };
    }

    /**
     * Normalisasi status pesanan ke nilai kanonik Inggris.
     */
    public static function normalizeStatus(?string $status): string
    {
        $clean = strtolower(trim((string) $status));

        foreach (self::STATUS_ALIASES as $canonical => $aliases) {
            if (in_array($clean, $aliases, true)) {
                return $canonical;
            }
        }

        return $clean !== '' ? $clean : 'pending';
    }

    /**
     * Ambil seluruh alias database untuk satu status kanonik.
     *
     * @return list<string>
     */
    public static function aliasesFor(string $canonical): array
    {
        $clean = strtolower(trim($canonical));

        return self::STATUS_ALIASES[$clean] ?? [$clean];
    }
}
