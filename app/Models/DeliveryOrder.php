<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryOrder extends Model
{
    use LogsActivity, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    /** Sudah dikonfirmasi: barang keluar dari stok dan boleh diterbitkan faktur. */
    public const STATUS_CONFIRMED = 'confirmed';

    /** Sudah masuk ke Faktur Penjualan. Barang tetap dihitung sebagai terkirim. */
    public const STATUS_INVOICED = 'invoiced';

    /** Sebagian qty Surat Jalan sudah masuk Faktur Penjualan. */
    public const STATUS_PARTIAL_INVOICED = 'partial_invoiced';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_CONFIRMED => 'Dikonfirmasi',
        self::STATUS_INVOICED => 'Invoice',
        self::STATUS_PARTIAL_INVOICED => 'Partial Invoice',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    /** Status yang berarti barang sudah benar-benar keluar dari stok. */
    public const STOCK_STATUSES = [
        self::STATUS_CONFIRMED,
        self::STATUS_INVOICED,
        self::STATUS_PARTIAL_INVOICED,
    ];

    /** Status yang masih boleh ditagihkan ke Faktur Penjualan. */
    public const INVOICEABLE_STATUSES = [
        self::STATUS_CONFIRMED,
        self::STATUS_PARTIAL_INVOICED,
    ];

    /** @deprecated Status lama, dipertahankan agar data/kode lama tetap terbaca. */
    public const STATUS_ISSUED = self::STATUS_DRAFT;

    protected $fillable = [
        'delivery_no', 'delivery_date', 'sales_order_id', 'customer_id',
        'customer_address_id', 'notes', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return ['delivery_date' => 'date'];
    }

    /**
     * Surat Jalan beserta relasi yang dibutuhkan halaman cetak.
     */
    public static function forPrint(int|string $id): self
    {
        return static::with([
            'salesOrder.salesman', 'salesOrder.preOrder', 'salesOrder.salesCanvas',
            'customer.primaryAddress', 'customerAddress', 'creator',
            'items.product', 'items.warehouse', 'items.unit',
        ])->findOrFail($id);
    }

    /**
     * Super admin, pembuat dokumen, dan salesman pemilik order boleh melihat/mencetak.
     */
    public function isAccessibleBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isSuperAdmin() || $this->created_by === $user->id) {
            return true;
        }

        $salesmanId = $user->salesman()->where('is_active', true)->value('id');

        return $this->salesOrder?->salesman_id === $salesmanId;
    }

    /**
     * Surat Jalan hanya bisa diubah/dihapus selama masih Draf.
     */
    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function editLockReason(): ?string
    {
        return $this->isEditable()
            ? null
            : 'Surat Jalan yang sudah dikonfirmasi/difakturkan/dibatalkan tidak dapat diubah.';
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    /**
     * Hitung ulang status penagihan dari faktur aktif yang memuat Surat Jalan ini:
     * seluruh qty ditagih = Invoice, sebagian = Partial Invoice, belum ada = Dikonfirmasi.
     */
    public function refreshInvoiceStatus(): void
    {
        if (! in_array($this->status, self::STOCK_STATUSES, true)) {
            return;
        }

        $this->loadMissing('items');
        $deliveredQty = (int) $this->items->sum('qty_delivered');
        $invoices = $this->salesInvoices()->with('items')->get();

        if ($invoices->isEmpty()) {
            $status = self::STATUS_CONFIRMED;
        } else {
            // Faktur dibuat per Surat Jalan utuh; qty faktur per item SO dibatasi qty kiriman ini.
            $invoicedQty = $this->items->sum(function ($item) use ($invoices) {
                $billed = (int) $invoices->flatMap->items
                    ->where('sales_order_item_id', $item->sales_order_item_id)
                    ->sum('qty');

                return min((int) $item->qty_delivered, $billed);
            });

            $status = $invoicedQty >= $deliveredQty ? self::STATUS_INVOICED : self::STATUS_PARTIAL_INVOICED;
        }

        if ($this->status !== $status) {
            $this->update(['status' => $status]);
        }
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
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

    public function salesReturns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryOrderItem::class);
    }

    public function salesInvoices(): BelongsToMany
    {
        return $this->belongsToMany(SalesInvoice::class, 'delivery_order_sales_invoice')
            ->withTimestamps();
    }
}
