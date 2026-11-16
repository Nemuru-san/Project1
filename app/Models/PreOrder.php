<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class PreOrder extends Model
{
    use LogsActivity, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_CONFIRMED = 'confirmed';

    /** DP sudah dibayar (sebagian dari nilai pesanan). */
    public const STATUS_PAID = 'paid';

    /** Sudah masuk Pesanan Penjualan. */
    public const STATUS_ORDERED = 'ordered';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_CONFIRMED => 'Dikonfirmasi',
        self::STATUS_PAID => 'Paid',
        self::STATUS_ORDERED => 'Ordered',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    /** Status yang boleh diterbitkan Pesanan Penjualan / menerima DP. */
    public const ORDERABLE_STATUSES = [self::STATUS_CONFIRMED, self::STATUS_PAID];

    public const DP_STATUS_UNPAID = 'unpaid';

    public const DP_STATUS_PARTIAL_PAID = 'partial_paid';

    public const DP_STATUS_PAID = 'paid';

    protected $fillable = [
        'pre_order_no', 'date', 'customer_id', 'customer_address_id', 'is_taxed',
        'tax_rate', 'subtotal', 'discount_total', 'tax_amount', 'grand_total',
        'dp_amount', 'dp_payment_status', 'notes', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_taxed' => 'boolean',
            'tax_rate' => 'decimal:2',
            'subtotal' => 'integer',
            'discount_total' => 'integer',
            'tax_amount' => 'integer',
            'grand_total' => 'integer',
            'dp_amount' => 'integer',
        ];
    }

    /**
     * Pesanan Awal hanya bisa diubah/dihapus selama masih Draf dan belum ada DP terposting.
     */
    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT
            && ! $this->dpAllocations()
                ->whereHas('payment', fn ($query) => $query->where('status', ArDpPayment::STATUS_POSTED))
                ->exists();
    }

    public function editLockReason(): ?string
    {
        if ($this->isEditable()) {
            return null;
        }

        return $this->status !== self::STATUS_DRAFT
            ? 'Pesanan Awal yang sudah dikonfirmasi tidak dapat diubah.'
            : 'Pesanan Awal sudah memiliki DP terposting sehingga tidak dapat diubah.';
    }

    /**
     * Pesanan Awal bisa dibatalkan selama belum masuk SO dan belum ada DP terposting.
     */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_CONFIRMED, self::STATUS_PAID], true)
            && ! $this->salesOrder()->exists()
            && $this->posted_dp_amount <= 0;
    }

    public function cancelLockReason(): ?string
    {
        if ($this->canBeCancelled()) {
            return null;
        }

        return match (true) {
            $this->status === self::STATUS_CANCELLED => 'Pesanan Awal sudah dibatalkan.',
            $this->status === self::STATUS_ORDERED || $this->salesOrder()->exists() => 'Pesanan Awal sudah masuk Pesanan Penjualan.',
            default => 'Pesanan Awal sudah memiliki DP terposting. Batalkan pembayaran DP terlebih dahulu.',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    /**
     * Sinkronkan status Dikonfirmasi <-> Paid dari DP terposting.
     * Draf, Ordered, dan Dibatalkan tidak disentuh.
     */
    public function syncPaidStatus(): void
    {
        if (! in_array($this->status, self::ORDERABLE_STATUSES, true)) {
            return;
        }

        $status = $this->freshPostedDpAmount() > 0 ? self::STATUS_PAID : self::STATUS_CONFIRMED;

        if ($this->status !== $status) {
            $this->update(['status' => $status]);
        }
    }

    /**
     * SO-nya dibatalkan: kembali ke Paid/Dikonfirmasi sesuai DP terposting.
     */
    public function releaseFromSalesOrder(): void
    {
        if ($this->status !== self::STATUS_ORDERED) {
            return;
        }

        $this->update(['status' => $this->freshPostedDpAmount() > 0 ? self::STATUS_PAID : self::STATUS_CONFIRMED]);
    }

    private function freshPostedDpAmount(): int
    {
        return (int) $this->dpAllocations()
            ->whereHas('payment', fn ($query) => $query->where('status', ArDpPayment::STATUS_POSTED))
            ->sum('amount');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function customerAddress(): BelongsTo
    {
        return $this->belongsTo(CustomerAddress::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(PreOrderItem::class);
    }

    public function dpPayments(): HasMany
    {
        return $this->hasMany(ArDpPayment::class);
    }

    public function dpAllocations(): HasMany
    {
        return $this->hasMany(ArDpPaymentAllocation::class);
    }

    /**
     * SO aktif hasil konversi. SO yang dibatalkan melepas Pesanan Awal supaya bisa dikonversi ulang.
     */
    public function salesOrder(): HasOne
    {
        return $this->hasOne(SalesOrder::class)->where('status', '!=', 'cancelled');
    }

    public function getPostedDpAmountAttribute(): int
    {
        if (array_key_exists('posted_dp_amount', $this->attributes)) {
            return (int) $this->attributes['posted_dp_amount'];
        }

        return (int) $this->dpAllocations()
            ->whereHas('payment', fn ($query) => $query->where('status', ArDpPayment::STATUS_POSTED))
            ->sum('amount');
    }

    public function getRemainingDpAmountAttribute(): int
    {
        return max(0, (int) $this->dp_amount - $this->posted_dp_amount);
    }

    public function syncDpPaymentStatus(): string
    {
        $postedAmount = (int) $this->dpAllocations()
            ->whereHas('payment', fn ($query) => $query->where('status', ArDpPayment::STATUS_POSTED))
            ->sum('amount');

        $status = match (true) {
            (int) $this->dp_amount > 0 && $postedAmount >= (int) $this->dp_amount => self::DP_STATUS_PAID,
            $postedAmount > 0 => self::DP_STATUS_PARTIAL_PAID,
            default => self::DP_STATUS_UNPAID,
        };

        if ($this->dp_payment_status !== $status) {
            $this->update(['dp_payment_status' => $status]);
        }

        $this->syncPaidStatus();

        return $status;
    }
}
