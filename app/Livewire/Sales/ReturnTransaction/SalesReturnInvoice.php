<?php

namespace App\Livewire\Sales\ReturnTransaction;

use App\Models\BankAccount;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\SalesReturnInvoice as ReturnInvoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class SalesReturnInvoice extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public int $perPage = 10;

    public bool $showModal = false;

    public bool $showDetail = false;

    public bool $showPostModal = false;

    public ?int $postTargetId = null;

    public bool $showCancelModal = false;

    public ?int $cancelTargetId = null;

    public ?ReturnInvoice $selectedInvoice = null;

    public string $invoiceDate = '';

    public ?int $salesReturnId = null;

    public ?int $salesInvoiceId = null;

    public string $customerReferenceNo = '';

    public string $notes = '';

    public int $subtotal = 0;

    public int $taxAmount = 0;

    public int $grandTotal = 0;

    /** Perkiraan uang yang dikembalikan tunai: nilai retur di atas sisa piutang faktur. */
    public int $refundAmount = 0;

    /** Rekening Kas/Bank sumber refund tunai (wajib bila ada refund). */
    public ?int $refundBankAccountId = null;

    /** Nilai refund yang akan terjadi saat faktur retur di modal posting diposting. */
    public int $postRefundAmount = 0;

    protected function rules(): array
    {
        return ['invoiceDate' => ['required', 'date', 'before_or_equal:today'], 'salesReturnId' => ['required', 'integer', 'exists:sales_returns,id'], 'salesInvoiceId' => ['required', 'integer', 'exists:sales_invoices,id'], 'customerReferenceNo' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string', 'max:1000'], 'refundBankAccountId' => ['nullable', 'integer']];
    }

    public function mount(): void
    {
        $this->invoiceDate = now()->toDateString();
        if ($id = request()->integer('invoice')) {
            $this->openDetail($id);
        }
        if ($returnId = request()->integer('return')) {
            $this->openCreate();
            $this->salesReturnId = $returnId;
            $this->updatedSalesReturnId();
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'statusFilter', 'dateFrom', 'dateTo', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function openCreate(): void
    {
        $this->authorizeModule();
        $this->resetForm();
        $this->showModal = true;
    }

    public function updatedSalesReturnId(): void
    {
        $this->salesInvoiceId = null;
        $this->subtotal = $this->taxAmount = $this->grandTotal = 0;
        $return = SalesReturn::with('items')->where('status', SalesReturn::STATUS_CONFIRMED)->whereDoesntHave('returnInvoice')->find($this->salesReturnId);
        if (! $return) {
            $this->salesReturnId = null;

            return;
        }
        $this->subtotal = (int) $return->items->sum('subtotal');
        $invoice = SalesInvoice::where('sales_order_id', $return->sales_order_id)->whereIn('status', SalesInvoice::POSTED_STATUSES)->first();
        if ($invoice) {
            $this->salesInvoiceId = $invoice->id;
            $this->taxAmount = $invoice->tax_amount > 0 ? (int) round($this->subtotal * 0.11) : 0;
            $this->grandTotal = $this->subtotal + $this->taxAmount;
        }
        $this->refreshRefundAmount();
    }

    public function updatedSalesInvoiceId(): void
    {
        $this->refreshRefundAmount();
    }

    private function refreshRefundAmount(): void
    {
        $amountDue = $this->salesInvoiceId ? (int) SalesInvoice::whereKey($this->salesInvoiceId)->value('amount_due') : 0;
        $this->refundAmount = $this->salesInvoiceId ? max(0, $this->grandTotal - $amountDue) : 0;
    }

    /**
     * Pastikan rekening refund aktif dan terhubung ke akun CoA; kembalikan id-nya.
     */
    private function validRefundBankAccountId(?int $id, string $errorKey): int
    {
        $account = $id ? BankAccount::where('is_active', true)->whereNotNull('chart_of_account_id')->find($id) : null;
        if (! $account) {
            throw ValidationException::withMessages([$errorKey => 'Pilih rekening Kas / Bank untuk mengembalikan uang pelanggan (refund tunai).']);
        }

        return $account->id;
    }

    public function save(): void
    {
        $this->authorizeModule();
        $this->validate();
        $invoice = DB::transaction(function () {
            $return = SalesReturn::with('items')->lockForUpdate()->where('status', SalesReturn::STATUS_CONFIRMED)->findOrFail($this->salesReturnId);
            if ($return->returnInvoice()->exists()) {
                throw ValidationException::withMessages(['salesReturnId' => 'Retur Penjualan ini sudah memiliki Faktur Retur.']);
            }
            $salesInvoice = SalesInvoice::lockForUpdate()->whereIn('status', SalesInvoice::POSTED_STATUSES)->findOrFail($this->salesInvoiceId);
            if ($salesInvoice->sales_order_id !== $return->sales_order_id || $salesInvoice->customer_id !== $return->customer_id) {
                throw ValidationException::withMessages(['salesInvoiceId' => 'Faktur Penjualan tidak sesuai dengan Retur Penjualan.']);
            }
            $subtotal = (int) $return->items->sum('subtotal');
            $tax = $salesInvoice->tax_amount > 0 ? (int) round($subtotal * 0.11) : 0;
            $total = $subtotal + $tax;
            if ($total <= 0) {
                throw ValidationException::withMessages(['salesInvoiceId' => 'Nilai Faktur Retur harus lebih dari Rp 0.']);
            }
            // Nilai di atas sisa piutang berarti pelanggan sudah membayar barang yang diretur: kembalikan tunai.
            $refund = max(0, $total - (int) $salesInvoice->amount_due);
            $refundAccountId = $refund > 0 ? $this->validRefundBankAccountId($this->refundBankAccountId, 'refundBankAccountId') : null;

            return ReturnInvoice::create(['credit_note_no' => $this->generateCode(), 'customer_reference_no' => trim($this->customerReferenceNo) ?: null, 'invoice_date' => $this->invoiceDate, 'sales_return_id' => $return->id, 'sales_invoice_id' => $salesInvoice->id, 'customer_id' => $return->customer_id, 'subtotal' => $subtotal, 'tax_amount' => $tax, 'grand_total' => $total, 'refund_amount' => $refund, 'refund_bank_account_id' => $refundAccountId, 'status' => ReturnInvoice::STATUS_DRAFT, 'notes' => trim($this->notes) ?: null, 'created_by' => Auth::id()]);
        });
        $this->resetForm();
        $this->dispatch('toast', message: "Faktur Retur {$invoice->credit_note_no} disimpan sebagai Draf.", type: 'success');
    }

    public function confirmPost(int $id): void
    {
        abort_unless(auth()->user()?->hasPermission('sales.return.sales-return-invoice.post'), 403);
        $returnInvoice = ReturnInvoice::with('salesInvoice')->whereKey($id)->where('status', ReturnInvoice::STATUS_DRAFT)->first();
        if ($returnInvoice) {
            $this->postTargetId = $id;
            // Sisa piutang bisa berubah sejak draf disimpan, jadi refund dihitung ulang di sini.
            $this->postRefundAmount = max(0, (int) $returnInvoice->grand_total - (int) $returnInvoice->salesInvoice?->amount_due);
            $this->refundBankAccountId = $returnInvoice->refund_bank_account_id;
            $this->resetErrorBag('postRefundBankAccountId');
            $this->showPostModal = true;
        }
    }

    public function post(): void
    {
        abort_unless(auth()->user()?->hasPermission('sales.return.sales-return-invoice.post'), 403);
        $refund = DB::transaction(function () {
            $returnInvoice = ReturnInvoice::with('customer')->lockForUpdate()->findOrFail($this->postTargetId);
            if ($returnInvoice->status !== ReturnInvoice::STATUS_DRAFT) {
                throw ValidationException::withMessages(['invoice' => 'Hanya Faktur Retur Draf yang dapat diposting.']);
            }
            $salesInvoice = SalesInvoice::lockForUpdate()->findOrFail($returnInvoice->sales_invoice_id);
            $refund = max(0, (int) $returnInvoice->grand_total - (int) $salesInvoice->amount_due);
            $refundAccountId = $refund > 0
                ? $this->validRefundBankAccountId($this->refundBankAccountId ?? $returnInvoice->refund_bank_account_id, 'postRefundBankAccountId')
                : null;
            $returnInvoice->update([
                'refund_amount' => $refund,
                'refund_bank_account_id' => $refundAccountId,
                'status' => ReturnInvoice::STATUS_POSTED,
                'posted_at' => now(),
                'posted_by' => Auth::id(),
            ]);
            if ($returnInvoice->receivableAmount() > 0) {
                $salesInvoice->decrement('amount_due', $returnInvoice->receivableAmount());
            }
            $salesInvoice->refreshPaymentStatus();
            $this->createJournal($returnInvoice->load('refundBankAccount'));

            return $refund;
        });
        $refund = $refund ?? 0;
        $this->showPostModal = false;
        $this->postTargetId = null;
        $this->postRefundAmount = 0;
        $this->refundBankAccountId = null;
        $this->dispatch('toast', message: $refund > 0
            ? 'Faktur Retur diposting. Kembalikan uang tunai ke pelanggan sebesar Rp '.number_format($refund, 0, ',', '.').'.'
            : 'Faktur Retur diposting, sisa piutang dikurangi, dan jurnal dibuat.', type: 'success');
    }

    public function closePost(): void
    {
        $this->showPostModal = false;
        $this->postTargetId = null;
        $this->postRefundAmount = 0;
        $this->refundBankAccountId = null;
        $this->resetErrorBag('postRefundBankAccountId');
    }

    private function createJournal(ReturnInvoice $invoice): void
    {
        if (JournalEntry::where('source_type', JournalEntry::SOURCE_SALES_RETURN_INVOICE)->where('source_id', $invoice->id)->exists()) {
            return;
        }
        $account = fn (string $code) => ChartOfAccount::where('code', $code)->where('is_active', true)->where('is_postable', true)->firstOrFail()->id;
        $journal = JournalEntry::create(['code' => $this->generateJournalCode(), 'date' => $invoice->invoice_date, 'source_type' => JournalEntry::SOURCE_SALES_RETURN_INVOICE, 'source_id' => $invoice->id, 'description' => 'Faktur Retur Penjualan '.$invoice->credit_note_no, 'status' => JournalEntry::STATUS_POSTED, 'created_by' => Auth::id()]);
        $journal->lines()->create(['chart_of_account_id' => $account('4100'), 'debit' => $invoice->subtotal, 'credit' => 0, 'description' => 'Pembalik pendapatan penjualan']);
        if ($invoice->tax_amount > 0) {
            $journal->lines()->create(['chart_of_account_id' => $account('2200'), 'debit' => $invoice->tax_amount, 'credit' => 0, 'description' => 'Pembalik PPN keluaran']);
        }
        if ($invoice->receivableAmount() > 0) {
            $journal->lines()->create(['chart_of_account_id' => $account('1300'), 'debit' => 0, 'credit' => $invoice->receivableAmount(), 'description' => 'Pengurangan piutang pelanggan']);
        }
        if ($invoice->refund_amount > 0) {
            $journal->lines()->create(['chart_of_account_id' => $invoice->refundBankAccount->chart_of_account_id, 'debit' => 0, 'credit' => $invoice->refund_amount, 'description' => 'Refund tunai retur ke pelanggan']);
        }
    }

    public function confirmCancel(int $id): void
    {
        if (! auth()->user()?->canCancelTransactions()) {
            $this->dispatch('toast', message: 'Anda tidak memiliki izin untuk membatalkan Faktur Retur.', type: 'error');

            return;
        }

        ReturnInvoice::findOrFail($id);
        $this->cancelTargetId = $id;
        $this->showCancelModal = true;
    }

    public function closeCancel(): void
    {
        $this->showCancelModal = false;
        $this->cancelTargetId = null;
    }

    /**
     * Batalkan faktur retur: bila sudah diposting, nota kredit dikembalikan ke sisa piutang faktur
     * penjualan dan jurnalnya dibatalkan. Retur penjualannya bisa difakturkan ulang.
     */
    public function cancelInvoice(): void
    {
        abort_unless(auth()->user()?->canCancelTransactions(), 403);
        if (! $this->cancelTargetId) {
            return;
        }

        DB::transaction(function () {
            $returnInvoice = ReturnInvoice::lockForUpdate()->findOrFail($this->cancelTargetId);

            if ($returnInvoice->status === ReturnInvoice::STATUS_POSTED) {
                $restoredInvoice = SalesInvoice::withTrashed()->find($returnInvoice->sales_invoice_id);
                // Hanya bagian yang dulu mengurangi piutang yang dikembalikan; refund tunai dibalik lewat jurnal batal.
                if ($returnInvoice->receivableAmount() > 0) {
                    $restoredInvoice?->increment('amount_due', $returnInvoice->receivableAmount());
                }
                $restoredInvoice?->refreshPaymentStatus();
                JournalEntry::where('source_type', JournalEntry::SOURCE_SALES_RETURN_INVOICE)
                    ->where('source_id', $returnInvoice->id)
                    ->update(['status' => JournalEntry::STATUS_CANCELLED]);
            }

            $returnInvoice->update(['status' => ReturnInvoice::STATUS_CANCELLED]);
            $returnInvoice->delete();
        });

        $this->closeCancel();
        $this->dispatch('toast', message: 'Faktur Retur Penjualan berhasil dibatalkan.', type: 'success');
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $invoice = ReturnInvoice::findOrFail($id);
        abort_unless($invoice->status === ReturnInvoice::STATUS_DRAFT, 422);
        $invoice->delete();
    }

    public function openDetail(int $id): void
    {
        $this->selectedInvoice = ReturnInvoice::withTrashed()->with(['customer', 'salesInvoice', 'refundBankAccount', 'salesReturn.items.product', 'salesReturn.items.unit'])->findOrFail($id);
        $this->showDetail = true;
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    private function authorizeModule(): void
    {
        abort_unless(auth()->user()?->hasPermission('sales.return.sales-return-invoice'), 403);
    }

    private function generateCode(): string
    {
        $prefix = 'SRI/'.now()->format('ym').'/';
        $last = ReturnInvoice::withTrashed()->where('credit_note_no', 'like', $prefix.'%')->orderByDesc('id')->value('credit_note_no');

        return $prefix.str_pad($last ? str($last)->afterLast('/')->toInteger() + 1 : 1, 4, '0', STR_PAD_LEFT);
    }

    private function generateJournalCode(): string
    {
        $prefix = 'JE/'.now()->format('ym').'/';
        $last = JournalEntry::withTrashed()->where('code', 'like', $prefix.'%')->orderByDesc('id')->value('code');

        return $prefix.str_pad($last ? str($last)->afterLast('/')->toInteger() + 1 : 1, 4, '0', STR_PAD_LEFT);
    }

    private function resetForm(): void
    {
        $this->reset(['showModal', 'salesReturnId', 'salesInvoiceId', 'customerReferenceNo', 'notes', 'subtotal', 'taxAmount', 'grandTotal', 'refundAmount', 'refundBankAccountId']);
        $this->invoiceDate = now()->toDateString();
        $this->resetErrorBag();
    }

    public function render()
    {
        $invoices = ReturnInvoice::with(['customer', 'salesReturn', 'salesInvoice'])->when($this->search, fn ($query) => $query->where(fn ($query) => $query->where('credit_note_no', 'like', '%'.$this->search.'%')->orWhere('customer_reference_no', 'like', '%'.$this->search.'%')->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', '%'.$this->search.'%'))))->when($this->statusFilter === ReturnInvoice::STATUS_CANCELLED, fn ($query) => $query->withTrashed())->when($this->statusFilter, fn ($query) => $query->where('status', $this->statusFilter))->when($this->dateFrom, fn ($query) => $query->whereDate('invoice_date', '>=', $this->dateFrom))->when($this->dateTo, fn ($query) => $query->whereDate('invoice_date', '<=', $this->dateTo))->latest('invoice_date')->latest('id')->paginate($this->perPage);
        $return = $this->salesReturnId ? SalesReturn::find($this->salesReturnId) : null;

        return view('livewire.sales.return-transaction.sales-return-invoice', ['invoices' => $invoices, 'salesReturns' => SalesReturn::with(['customer', 'salesOrder'])->where('status', SalesReturn::STATUS_CONFIRMED)->whereDoesntHave('returnInvoice')->latest('return_date')->get(), 'salesInvoices' => $return ? SalesInvoice::where('sales_order_id', $return->sales_order_id)->whereIn('status', SalesInvoice::POSTED_STATUSES)->get() : collect(), 'bankAccounts' => BankAccount::where('is_active', true)->whereNotNull('chart_of_account_id')->orderBy('name')->get()]);
    }
}
