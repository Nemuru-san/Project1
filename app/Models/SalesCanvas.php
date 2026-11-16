<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesCanvas extends Model
{
    use LogsActivity, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_CONFIRMED = 'confirmed';

    /** Sudah masuk Pesanan Penjualan. */
    public const STATUS_ORDERED = 'ordered';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_CONFIRMED => 'Dikonfirmasi',
        self::STATUS_ORDERED => 'Ordered',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    protected $fillable = [
        'canvas_no',
        'date',
        'salesman_id',
        'customer_id',
        'customer_address_id',
        'is_taxed',
        'tax_rate',
        'subtotal',
        'discount_total',
        'tax_amount',
        'grand_total',
        'notes',
        'status',
        'created_by',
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
        ];
    }

    /**
     * Penjualan Kanvas hanya bisa diubah/dihapus selama masih Draf.
     */
    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function editLockReason(): ?string
    {
        return $this->isEditable()
            ? null
            : 'Penjualan Kanvas yang sudah dikonfirmasi tidak dapat diubah.';
    }

    /**
     * Kanvas bisa dibatalkan selama masih Draf/Dikonfirmasi (belum masuk SO).
     */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_CONFIRMED], true)
            && ! $this->salesOrder()->exists();
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    public function salesman(): BelongsTo
    {
        return $this->belongsTo(Salesman::class)->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function customerAddress(): BelongsTo
    {
        return $this->belongsTo(CustomerAddress::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesCanvasItem::class);
    }

    /**
     * SO aktif dari kanvas ini. SO yang dibatalkan melepas kanvas supaya bisa dipakai ulang.
     */
    public function salesOrder(): HasOne
    {
        return $this->hasOne(SalesOrder::class)->where('status', '!=', 'cancelled');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }
}
