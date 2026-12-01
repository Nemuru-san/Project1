<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseReturnInvoice extends Model
{
    use LogsActivity, SoftDeletes;

    public const STATUS_DRAFT = 'Draft';

    public const STATUS_POSTED = 'Posted';

    // Faktur retur batal: status ini + soft delete, sehingga returnya bisa difakturkan ulang.
    public const STATUS_CANCELLED = 'Cancelled';

    protected $fillable = ['credit_note_no', 'supplier_credit_no', 'invoice_date', 'purchase_return_id', 'purchase_invoice_id', 'supplier_id', 'subtotal', 'tax_amount', 'grand_total', 'refund_amount', 'refund_bank_account_id', 'status', 'notes', 'posted_at', 'posted_by', 'created_by'];

    protected $casts = ['invoice_date' => 'date', 'subtotal' => 'integer', 'tax_amount' => 'integer', 'grand_total' => 'integer', 'refund_amount' => 'integer', 'posted_at' => 'datetime'];

    /** Bagian nilai retur yang dipakai mengurangi utang (sisanya diterima tunai dari supplier). */
    public function payableAmount(): int
    {
        return max(0, (int) $this->grand_total - (int) $this->refund_amount);
    }

    public function refundBankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'refund_bank_account_id')->withTrashed();
    }

    public function purchaseReturn(): BelongsTo
    {
        return $this->belongsTo(PurchaseReturn::class);
    }

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }
}
