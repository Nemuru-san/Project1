<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesInvoice extends Model
{
    use LogsActivity, SoftDeletes;

    public const STATUS_DRAFT = 'Draft';

    public const STATUS_CONFIRMED = 'Confirmed';

    // Faktur batal disimpan dengan status ini lalu di-soft-delete, sehingga tidak lagi
    // dihitung sebagai faktur aktif oleh SO, Surat Jalan, maupun laporan piutang.
    public const STATUS_CANCELLED = 'Cancelled';

    public const STATUS_PARTIAL_PAID = 'Partial Paid';

    public const STATUS_PAID = 'Paid';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_CONFIRMED => 'Dikonfirmasi',
        self::STATUS_PARTIAL_PAID => 'Partial Paid',
        self::STATUS_PAID => 'Paid',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    /** Faktur yang sudah diposting (menjadi piutang), apa pun status pembayarannya. */
    public const POSTED_STATUSES = [
        self::STATUS_CONFIRMED,
        self::STATUS_PARTIAL_PAID,
        self::STATUS_PAID,
    ];

    protected $fillable = [
        'invoice_no', 'invoice_date', 'due_date', 'sales_order_id', 'customer_id',
        'subtotal', 'discount_total', 'tax_amount', 'grand_total', 'dp_amount',
        'paid_amount', 'amount_due', 'status', 'confirmed_at', 'confirmed_by',
        'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'integer',
            'discount_total' => 'integer',
            'tax_amount' => 'integer',
            'grand_total' => 'integer',
            'dp_amount' => 'integer',
            'paid_amount' => 'integer',
            'amount_due' => 'integer',
            'confirmed_at' => 'datetime',
        ];
    }

    /**
     * Faktur beserta relasi yang dibutuhkan halaman cetak.
     */
    public static function forPrint(int|string $id): self
    {
        return static::with([
            'salesOrder.salesman', 'salesOrder.customerAddress', 'salesOrder.preOrder', 'salesOrder.salesCanvas',
            'customer.primaryAddress', 'creator',
            'items.product', 'items.warehouse', 'items.unit', 'deliveryOrders',
        ])->findOrFail($id);
    }

    /**
     * Faktur hanya bisa diubah/dihapus selama masih Draf dan belum ada pembayaran.
     * Begitu dikonfirmasi atau dibayar, faktur terkunci permanen.
     */
    public function isEditable(): bool
    {
        return $this->status === self::STATUS_DRAFT && (int) $this->paid_amount <= 0;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    public function isPosted(): bool
    {
        return in_array($this->status, self::POSTED_STATUSES, true);
    }

    /**
     * Hitung ulang status pembayaran faktur terposting:
     * sisa tagihan nol = Paid, sudah ada pembayaran = Partial Paid, selain itu Dikonfirmasi.
     */
    public function refreshPaymentStatus(): void
    {
        if (! $this->isPosted()) {
            return;
        }

        $status = match (true) {
            (int) $this->amount_due <= 0 => self::STATUS_PAID,
            (int) $this->paid_amount > 0 => self::STATUS_PARTIAL_PAID,
            default => self::STATUS_CONFIRMED,
        };

        if ($this->status !== $status) {
            $this->update(['status' => $status]);
        }
    }

    public function editLockReason(): ?string
    {
        if ($this->isEditable()) {
            return null;
        }

        if ($this->status !== self::STATUS_DRAFT) {
            return 'Faktur Penjualan berstatus '.$this->statusLabel().' tidak dapat diubah lagi.';
        }

        return 'Faktur Penjualan sudah menerima pembayaran sehingga tidak dapat diubah lagi.';
    }

    /**
     * Sama dengan daftar Faktur Penjualan: Super Admin, pembuat faktur, atau salesman pemilik SO /
     * Sales Kanvasnya. Dipakai untuk melindungi halaman lihat & cetak faktur dari akses lewat URL.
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
        if (! $salesmanId) {
            return false;
        }

        $this->loadMissing('salesOrder.salesCanvas');

        return $this->salesOrder?->salesman_id === $salesmanId
            || $this->salesOrder?->salesCanvas?->salesman_id === $salesmanId;
    }

    /**
     * Faktur bisa dibatalkan selama belum ada Pembayaran Piutang (draf maupun posting) dan retur.
     */
    public function cancelLockReason(): ?string
    {
        if ($this->trashed() || $this->status === self::STATUS_CANCELLED) {
            return 'Faktur Penjualan sudah dibatalkan.';
        }

        if ((int) $this->paid_amount > 0 || $this->payments()->where('status', '!=', ArPayment::STATUS_CANCELLED)->exists()) {
            return 'Faktur Penjualan tidak dapat dibatalkan karena sudah memiliki Pembayaran Piutang.';
        }

        if ($this->salesReturnInvoices()->exists()) {
            return 'Faktur Penjualan tidak dapat dibatalkan karena sudah memiliki Faktur Retur.';
        }

        return null;
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function deliveryOrders(): BelongsToMany
    {
        return $this->belongsToMany(DeliveryOrder::class, 'delivery_order_sales_invoice')
            ->withTimestamps();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function salesmanFee(): HasOne
    {
        return $this->hasOne(SalesmanFee::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesInvoiceItem::class);
    }

    public function salesReturnInvoices(): HasMany
    {
        return $this->hasMany(SalesReturnInvoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ArPayment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by')->withTrashed();
    }
}
