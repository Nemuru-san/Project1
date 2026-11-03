<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseOrder extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'code',
        'date',
        'supplier_id',
        'user_id',
        'total_price',
        'tax',
        'ppn',
        'purchase_note',
        'gross',
        'nett',
        'status',
        'closed_at',
        'closed_by',
        'close_note',
    ];

    protected $casts = [
        'date' => 'date',
        'tax' => 'boolean',
        'total_price' => 'integer',
        'gross' => 'integer',
        'nett' => 'integer',
        'closed_at' => 'datetime',
    ];

    const STATUS_DRAFT = 'Draft';

    const STATUS_APPROVED = 'Approved';

    const STATUS_RECEIVED = 'Received';

    const STATUS_PARTIALLY_RECEIVED = 'Partially Received';

    const STATUS_PARTIAL_PAID = 'Partial Paid';

    const STATUS_PARITAL_PAID = self::STATUS_PARTIAL_PAID;

    const STATUS_PAID = 'Paid';

    const STATUS_CANCELLED = 'Cancelled';

    public static function statusOptions(): array
    {
        return [
            self::STATUS_DRAFT,
            self::STATUS_APPROVED,
            self::STATUS_RECEIVED,
            self::STATUS_PARTIALLY_RECEIVED,
            self::STATUS_PARITAL_PAID,
            self::STATUS_PAID,
            self::STATUS_CANCELLED,
        ];
    }

    /**
     * PO bisa dibatalkan selama belum ada Penerimaan Barang aktif (selain yang dibatalkan).
     */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_APPROVED], true)
            && ! $this->isClosed()
            && ! $this->goodsReceives()->where('status', '!=', GoodsReceive::STATUS_CANCELLED)->exists()
            && ! $this->purchaseInvoices()->exists();
    }

    public function cancelLockReason(): ?string
    {
        if ($this->canBeCancelled()) {
            return null;
        }

        if ($this->status === self::STATUS_CANCELLED) {
            return 'Pesanan Pembelian sudah dibatalkan.';
        }

        return 'Pesanan Pembelian tidak dapat dibatalkan karena sudah memiliki Penerimaan Barang.';
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'purchase_order_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    /**
     * PO hanya bisa diubah/dihapus selama masih Draf dan belum ditutup.
     */
    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT && ! $this->isClosed();
    }

    public function editLockReason(): ?string
    {
        if ($this->isEditable()) {
            return null;
        }

        if ($this->isClosed()) {
            return 'Pesanan Pembelian sudah ditutup sehingga tidak dapat diubah.';
        }

        return 'Pesanan Pembelian berstatus '.$this->status.' tidak dapat diubah lagi.';
    }

    /**
     * Total qty yang sudah diterima (GR Received / Invoiced) untuk seluruh item PO.
     */
    public function receivedQty(): int
    {
        return (int) GoodsReceiveItem::query()
            ->whereIn('purchase_order_item_id', $this->items()->select('id'))
            ->whereHas('goodsReceive', fn ($query) => $query->whereIn('status', GoodsReceive::STOCK_STATUSES))
            ->sum('qty_received');
    }

    public function orderedQty(): int
    {
        return (int) $this->items()->sum('qty');
    }

    /**
     * Ikut memuat total qty diterima per item, supaya sisa penerimaan bisa
     * dihitung tanpa query tambahan per PO saat mengisi daftar pilihan.
     */
    public function scopeWithReceiptProgress(Builder $query): void
    {
        $query->with(['items' => fn ($item) => $item->withSum([
            'goodsReceiveItems as received_qty' => fn ($receiveItem) => $receiveItem->whereHas(
                'goodsReceive',
                fn ($receive) => $receive->whereIn('status', GoodsReceive::STOCK_STATUSES)
            ),
        ], 'qty_received')]);
    }

    /**
     * Masih ada item yang belum diterima penuh. Butuh scopeWithReceiptProgress().
     */
    public function hasOutstandingReceipt(): bool
    {
        return $this->items->contains(fn ($item) => (int) $item->qty > (int) ($item->received_qty ?? 0));
    }

    /**
     * PO yang sudah disetujui, belum ditutup, dan masih punya sisa barang belum diterima.
     */
    public function canBeClosed(): bool
    {
        return ! $this->isClosed()
            && ! in_array($this->status, [self::STATUS_DRAFT, self::STATUS_CANCELLED], true)
            && $this->receivedQty() < $this->orderedQty();
    }

    public function purchaseInvoices(): HasMany
    {
        return $this->hasMany(PurchaseInvoice::class, 'purchase_order_id');
    }

    public function goodsReceives(): HasMany
    {
        return $this->hasMany(GoodsReceive::class, 'purchase_order_id');
    }

    /**
     * Hitung ulang status pembayaran PO dari seluruh fakturnya.
     *
     * Lunas berarti tagihan PO sudah selesai, bukan total bayar >= nilai PO, karena
     * nilai yang ditagih bisa lebih kecil dari PO (PO ditutup atau dikurangi retur):
     * tidak ada lagi barang yang ditunggu, semua GR sudah difakturkan, dan semua
     * faktur aktif sudah lunas.
     */
    public function refreshPaymentStatus(): void
    {
        if (in_array($this->status, [self::STATUS_DRAFT, self::STATUS_CANCELLED], true)) {
            return;
        }

        if ($this->isFullyBilledAndPaid()) {
            $this->update(['status' => self::STATUS_PAID]);

            return;
        }

        if ((int) $this->purchaseInvoices()->sum('paid_amount') > 0) {
            $this->update(['status' => self::STATUS_PARTIAL_PAID]);

            return;
        }

        // Belum ada pembayaran: status penerimaan dibiarkan apa adanya, kecuali PO
        // masih berstatus bayar karena pembayarannya baru saja dibatalkan.
        if (in_array($this->status, [self::STATUS_PAID, self::STATUS_PARTIAL_PAID], true)) {
            $receivedQty = $this->receivedQty();

            $this->update([
                'status' => match (true) {
                    $receivedQty <= 0 => self::STATUS_APPROVED,
                    $receivedQty >= $this->orderedQty() => self::STATUS_RECEIVED,
                    default => self::STATUS_PARTIALLY_RECEIVED,
                },
            ]);
        }
    }

    private function isFullyBilledAndPaid(): bool
    {
        $hasOutstandingReceipt = ! $this->isClosed() && $this->receivedQty() < $this->orderedQty();

        if ($hasOutstandingReceipt) {
            return false;
        }

        $hasUninvoicedReceipt = $this->goodsReceives()
            ->whereIn('status', [GoodsReceive::STATUS_DRAFT, GoodsReceive::STATUS_RECEIVED])
            ->exists();

        if ($hasUninvoicedReceipt) {
            return false;
        }

        $invoices = $this->purchaseInvoices();

        return $invoices->exists()
            && ! $invoices->where('payment_status', '!=', PurchaseInvoice::PAYMENT_PAID)->exists();
    }
}
