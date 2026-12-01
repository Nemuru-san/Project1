<?php

namespace App\Livewire\Sales\Transaction;

use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\PreOrder;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductPrice;
use App\Models\SalesCanvas;
use App\Models\SalesOrder as SalesOrderModel;
use App\Models\Warehouse;
use App\Services\Inventory\AvailableForSalesService;
use App\Services\Inventory\StockQuantityFormatter;
use App\Services\Sales\CustomerCreditService;
use App\Services\Sales\DirectSalesCheckoutService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class SalesOrder extends Component
{
    use WithPagination;

    public string $search = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $statusFilter = '';

    public int $perPage = 10;

    public bool $showTrashed = false;

    public bool $showModal = false;

    public bool $showProductModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deleteTargetId = null;

    public ?int $confirmTargetId = null;

    public bool $showConfirmModal = false;

    public ?int $checkoutTargetId = null;

    public bool $showCheckoutModal = false;

    /** SO Langsung yang baru selesai checkout: menampilkan tombol Cetak Struk (thermal). */
    public ?int $receiptOrderId = null;

    public string $receiptInvoiceNo = '';

    public int $receiptRemaining = 0;

    public ?SalesOrderModel $selectedOrder = null;

    public string $sourceType = 'manual';

    public string $orderType = 'regular';

    public string $orderNo = '';

    public string $date = '';

    public ?int $salesCanvasId = null;

    public ?int $preOrderId = null;

    public ?int $customerId = null;

    public ?int $customerAddressId = null;

    public bool $tax = false;

    public string $notes = '';

    public array $items = [];

    public string $productSearch = '';

    public ?int $categoryFilter = null;

    public array $selectedProductIds = [];

    public string $scanCode = '';

    public ?int $scanWarehouseId = null;

    public string $paymentMode = 'paid';

    public string $paymentMethod = 'Tunai';

    public ?int $bankAccountId = null;

    public int $paidAmount = 0;

    // DP terposting dari Pesanan Awal (hanya untuk SO bersumber Pre Order).
    public int $dpAmount = 0;

    public bool $showCancelOrderModal = false;

    public ?int $cancelOrderTargetId = null;

    protected function rules(): array
    {
        $currentOrder = $this->editingId
            ? SalesOrderModel::query()->find($this->editingId)
            : null;

        return [
            'date' => ['required', 'date'],
            'orderType' => ['required', Rule::in(['regular', 'direct'])],
            'sourceType' => ['required', Rule::in(['manual', 'sales_canvas', 'pre_order'])],
            'salesCanvasId' => ['nullable', 'required_if:sourceType,sales_canvas', 'integer', Rule::exists('sales_canvases', 'id')->where(function ($query) use ($currentOrder) {
                $query->whereNull('deleted_at')->where(function ($query) use ($currentOrder) {
                    $query->where('status', SalesCanvas::STATUS_CONFIRMED);

                    if ($currentOrder?->sales_canvas_id) {
                        $query->orWhere('id', $currentOrder->sales_canvas_id);
                    }
                });
            })],
            'preOrderId' => ['nullable', 'required_if:sourceType,pre_order', 'integer', Rule::exists('pre_orders', 'id')->where(function ($query) use ($currentOrder) {
                $query->whereNull('deleted_at')->where(function ($query) use ($currentOrder) {
                    $query->whereIn('status', PreOrder::ORDERABLE_STATUSES);

                    if ($currentOrder?->pre_order_id) {
                        $query->orWhere('id', $currentOrder->pre_order_id);
                    }
                });
            })],
            'customerId' => ['required', 'integer', 'exists:customers,id'],
            'customerAddressId' => ['nullable', 'integer', Rule::exists('customer_addresses', 'id')->where(fn ($query) => $query->where('customer_id', $this->customerId)->whereNull('deleted_at'))],
            'tax' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'items.*.unit_id' => ['required', 'integer', 'exists:product_units,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.conversion' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'integer', 'min:0'],
            'items.*.discount_amount' => ['required', 'integer', 'min:0'],
        ];
    }

    protected $messages = [
        'customerId.required' => 'Pelanggan wajib dipilih.',
        'salesCanvasId.required_if' => 'Nomor Sales Kanvas wajib dipilih.',
        'salesCanvasId.exists' => 'Penjualan Kanvas harus berstatus Dikonfirmasi dan belum digunakan pada Pesanan Penjualan lain.',
        'preOrderId.required_if' => 'Nomor Pre Order wajib dipilih.',
        'preOrderId.exists' => 'Pesanan Awal harus berstatus Dikonfirmasi dan belum digunakan pada Pesanan Penjualan lain.',
        'items.required' => 'Tambahkan minimal satu produk.',
        'items.min' => 'Tambahkan minimal satu produk.',
        'items.*.warehouse_id.required' => 'Gudang wajib dipilih.',
        'items.*.qty.min' => 'Qty minimal 1.',
    ];

    public function mount(): void
    {
        $this->date = now()->format('Y-m-d');

        if ($orderId = request()->integer('order')) {
            $this->openDetail($orderId);
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedShowTrashed(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'dateFrom', 'dateTo', 'showTrashed']);
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->orderNo = $this->generateCode();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $order = SalesOrderModel::with(['items.product.prices.unit', 'items.product.baseUnit'])->findOrFail($id);
        $this->authorizeOrder($order);

        if ($order->status !== 'draft') {
            $this->dispatch('toast', message: 'Pesanan Penjualan yang sudah diproses tidak dapat diubah.', type: 'error');

            return;
        }

        $this->resetForm();
        $this->editingId = $order->id;
        $this->orderNo = $order->order_no;
        $this->date = $order->date->format('Y-m-d');
        $this->orderType = $order->order_type ?? 'regular';
        $this->sourceType = $order->sales_canvas_id ? 'sales_canvas' : ($order->pre_order_id ? 'pre_order' : 'manual');
        $this->salesCanvasId = $order->sales_canvas_id;
        $this->preOrderId = $order->pre_order_id;
        $this->customerId = $order->customer_id;
        $this->customerAddressId = $order->customer_address_id;
        $this->tax = $order->is_taxed;
        $this->notes = $order->notes ?? '';
        $this->dpAmount = $order->pre_order_id
            ? (int) PreOrder::withTrashed()->find($order->pre_order_id)?->posted_dp_amount
            : (int) $order->dp_amount;
        $this->items = $order->items->map(fn ($item) => $this->makeItem(
            $item->product,
            $item->warehouse_id,
            $item->unit_id,
            $item->qty,
            $item->unit_price,
            $item->discount_amount,
        ))->toArray();
        $this->showModal = true;
    }

    public function updatedCustomerId(): void
    {
        if ($this->restorePreOrderCustomer()) {
            return;
        }

        $this->customerAddressId = null;
    }

    public function updatedCustomerAddressId(): void
    {
        $this->restorePreOrderCustomer();
    }

    /**
     * SO dari Pre Order: customer & alamat pengiriman terkunci mengikuti Pre Order.
     * Mengembalikan nilai yang diubah ke milik Pre Order; true bila sedang terkunci.
     */
    private function restorePreOrderCustomer(): bool
    {
        if ($this->sourceType !== 'pre_order' || ! $this->preOrderId) {
            return false;
        }

        $preOrder = PreOrder::withTrashed()->find($this->preOrderId, ['id', 'customer_id', 'customer_address_id']);
        if (! $preOrder) {
            return false;
        }

        $this->customerId = $preOrder->customer_id;
        $this->customerAddressId = $preOrder->customer_address_id;

        return true;
    }

    public function updatedSourceType(): void
    {
        if ($this->sourceType !== 'sales_canvas') {
            $this->salesCanvasId = null;
        }

        if ($this->sourceType !== 'pre_order') {
            $this->preOrderId = null;
            $this->dpAmount = 0;
        }

        if (! $this->editingId) {
            $this->items = [];
        }
    }

    public function updatedOrderType(): void
    {
        if ($this->orderType === 'direct') {
            $this->sourceType = 'manual';
            $this->salesCanvasId = null;
            $this->preOrderId = null;
            $this->scanWarehouseId ??= Warehouse::query()->orderBy('id')->value('id');
        }

        if (! $this->editingId) {
            $this->orderNo = $this->generateCode();
        }
    }

    public function updatedPaymentMode(): void
    {
        $this->paidAmount = match ($this->paymentMode) {
            'paid' => $this->totals()['grand_total'],
            'credit' => 0,
            default => $this->paidAmount,
        };
    }

    public function updatedSalesCanvasId(): void
    {
        if ($this->sourceType !== 'sales_canvas' || ! $this->salesCanvasId) {
            $this->items = [];

            return;
        }

        $canvas = SalesCanvas::with(['items.product.prices.unit', 'items.product.baseUnit'])
            ->where('status', SalesCanvas::STATUS_CONFIRMED)
            ->whereDoesntHave('salesOrder')
            ->findOrFail($this->salesCanvasId);

        if (! auth()->user()?->isSuperAdmin() && ! auth()->user()?->canPerform('sales.transaction.salesOrder', 'verify')) {
            $salesmanId = auth()->user()?->salesman()->where('is_active', true)->value('id');
            abort_unless($salesmanId && $canvas->salesman_id === $salesmanId, 403);
        }

        $this->loadSource($canvas);
    }

    public function updatedPreOrderId(): void
    {
        if ($this->sourceType !== 'pre_order' || ! $this->preOrderId) {
            $this->items = [];
            $this->dpAmount = 0;

            return;
        }

        $preOrder = PreOrder::with(['items.product.prices.unit', 'items.product.baseUnit'])
            ->whereIn('status', PreOrder::ORDERABLE_STATUSES)
            ->whereDoesntHave('salesOrder')
            ->findOrFail($this->preOrderId);

        if (! auth()->user()?->isSuperAdmin() && ! $this->canManagePreOrders()) {
            abort_unless($preOrder->created_by === Auth::id(), 403);
        }

        $this->loadSource($preOrder);
        $this->dpAmount = $preOrder->posted_dp_amount;
    }

    public function openProductPicker(): void
    {
        $this->selectedProductIds = [];
        $this->productSearch = '';
        $this->categoryFilter = null;
        $this->showProductModal = true;
    }

    public function addSelectedProducts(): void
    {
        foreach (array_unique(array_map('intval', $this->selectedProductIds)) as $productId) {
            $this->addProduct($productId);
        }

        $this->showProductModal = false;
        $this->selectedProductIds = [];
    }

    public function addProduct(int $productId): void
    {
        if (collect($this->items)->contains('product_id', $productId)) {
            return;
        }

        $product = Product::with(['prices.unit', 'baseUnit'])->findOrFail($productId);
        $this->items[] = $this->makeItem($product);
    }

    public function scanProduct(): void
    {
        $this->validate([
            'scanCode' => ['required', 'string', 'max:255'],
            'scanWarehouseId' => ['required', 'integer', 'exists:warehouses,id'],
        ], [
            'scanCode.required' => 'Scan atau masukkan barcode/SKU produk.',
            'scanWarehouseId.required' => 'Gudang scan wajib dipilih.',
        ]);

        $code = trim($this->scanCode);
        $product = Product::with(['prices.unit', 'baseUnit'])
            ->whereHas('prices')
            ->where(fn (Builder $query) => $query->where('barcode', $code)->orWhere('sku', $code))
            ->first();

        if (! $product) {
            $this->addError('scanCode', "Produk dengan barcode/SKU {$code} tidak ditemukan.");
            $this->dispatch('scan-focus');

            return;
        }

        $index = collect($this->items)->search(fn (array $item) => (int) $item['product_id'] === $product->id
            && (int) $item['warehouse_id'] === $this->scanWarehouseId);

        if ($index !== false) {
            $this->items[$index]['qty'] = (int) $this->items[$index]['qty'] + 1;
        } else {
            $this->items[] = $this->makeItem($product, $this->scanWarehouseId);
        }

        $this->scanCode = '';
        $this->resetErrorBag('scanCode');
        $this->dispatch('scan-focus');
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function updatedItems(mixed $value, ?string $key = null): void
    {
        if ($key === null) {
            return;
        }

        [$index, $field] = array_pad(explode('.', $key), 2, null);

        if (! isset($this->items[$index])) {
            return;
        }

        if ($field === 'unit_id') {
            $price = ProductPrice::where('product_id', $this->items[$index]['product_id'])->where('unit_id', $value)->first();
            $this->items[$index]['conversion'] = (int) ($price?->conversion ?? 1);
            $this->items[$index]['unit_price'] = (int) ($price?->price ?? 0);
        }

        if ($field === 'warehouse_id') {
            $this->refreshItemStock((int) $index);
        }
    }

    public function save(): void
    {
        $this->persist(false);
    }

    public function checkout(): void
    {
        if (! auth()->user()?->canPerform('sales.transaction.salesOrder', 'verify')) {
            throw ValidationException::withMessages(['checkout' => 'Anda tidak memiliki izin untuk checkout Penjualan Langsung.']);
        }
        if ($this->orderType !== 'direct') {
            throw ValidationException::withMessages(['checkout' => 'Checkout hanya tersedia untuk mode Penjualan Langsung / Scan.']);
        }

        $this->paidAmount = $this->validatedPaidAmount($this->totals()['grand_total']);
        $this->persist(true);
    }

    /**
     * Checkout dari daftar: buka modal pembayaran untuk Penjualan Langsung berstatus Draf
     * yang sudah tersimpan, tanpa harus membuka form edit.
     */
    public function openCheckout(int $id): void
    {
        if (! auth()->user()?->canPerform('sales.transaction.salesOrder', 'verify')) {
            $this->dispatch('toast', message: 'Anda tidak memiliki izin untuk checkout Penjualan Langsung.', type: 'error');

            return;
        }
        $order = SalesOrderModel::findOrFail($id);
        if ($order->order_type !== 'direct') {
            $this->dispatch('toast', message: 'Checkout hanya tersedia untuk Penjualan Langsung / Scan.', type: 'error');

            return;
        }
        if ($order->status !== 'draft') {
            $this->dispatch('toast', message: 'Hanya Penjualan Langsung berstatus Draf yang dapat di-checkout.', type: 'error');

            return;
        }

        $this->reset(['bankAccountId', 'paidAmount']);
        $this->paymentMode = 'paid';
        $this->paymentMethod = 'Tunai';
        $this->resetErrorBag();
        $this->checkoutTargetId = $id;
        $this->showCheckoutModal = true;
    }

    public function closeCheckout(): void
    {
        $this->showCheckoutModal = false;
        $this->checkoutTargetId = null;
        $this->resetErrorBag();
    }

    public function processCheckout(): void
    {
        if (! auth()->user()?->canPerform('sales.transaction.salesOrder', 'verify')) {
            throw ValidationException::withMessages(['checkout' => 'Anda tidak memiliki izin untuk checkout Penjualan Langsung.']);
        }
        if (! $this->checkoutTargetId) {
            return;
        }

        $order = SalesOrderModel::findOrFail($this->checkoutTargetId);
        $paidAmount = $this->validatedPaidAmount((int) $order->grand_total);

        $result = app(DirectSalesCheckoutService::class)->handle(
            $order->id,
            $paidAmount,
            $this->bankAccountId,
            $this->paymentMethod,
            (int) Auth::id(),
        );

        $this->closeCheckout();
        $this->showReceipt($order->id, $result['invoice']);
    }

    /**
     * Setelah checkout: tampilkan ringkasan + tombol Cetak Struk (tidak langsung mencetak).
     */
    private function showReceipt(int $orderId, $invoice): void
    {
        $this->receiptOrderId = $orderId;
        $this->receiptInvoiceNo = $invoice->invoice_no;
        $this->receiptRemaining = (int) $invoice->fresh()->amount_due;
        $this->dispatch('toast', message: "Checkout berhasil. Faktur {$this->receiptInvoiceNo}, sisa tagihan Rp ".number_format($this->receiptRemaining, 0, ',', '.'), type: 'success');
    }

    /**
     * Saat validasi gagal, minta form menggulir ke pesan error pertama
     * (error pembayaran letaknya jauh di bawah tombol Checkout).
     */
    public function exception($e, $stopPropagation): void
    {
        if ($e instanceof ValidationException) {
            $this->dispatch('scroll-to-error');
        }
    }

    public function closeReceipt(): void
    {
        $this->reset(['receiptOrderId', 'receiptInvoiceNo', 'receiptRemaining']);
    }

    /**
     * Validasi input pembayaran dan kembalikan nominal yang benar-benar dibayar
     * sesuai jenis pembayaran (lunas = total, kredit = 0, sebagian = input user).
     */
    private function validatedPaidAmount(int $total): int
    {
        $this->validate([
            'paymentMode' => ['required', Rule::in(['paid', 'partial', 'credit'])],
            'paymentMethod' => ['required', Rule::in(['Tunai', 'Transfer', 'Giro'])],
            'bankAccountId' => ['nullable', 'required_unless:paymentMode,credit', 'integer', Rule::exists('bank_accounts', 'id')->where(fn ($query) => $query->where('is_active', true)->whereNull('deleted_at'))],
            'paidAmount' => ['required', 'integer', 'min:0'],
        ], [
            'bankAccountId.required_unless' => 'Akun Kas / Bank wajib dipilih untuk pembayaran Lunas atau Bayar Sebagian.',
            'bankAccountId.exists' => 'Akun Kas / Bank tidak aktif atau tidak ditemukan.',
        ]);

        $paidAmount = match ($this->paymentMode) {
            'paid' => $total,
            'credit' => 0,
            default => $this->paidAmount,
        };
        if ($this->paymentMode === 'partial' && ($paidAmount <= 0 || $paidAmount >= $total)) {
            throw ValidationException::withMessages(['paidAmount' => 'Pembayaran sebagian harus lebih dari Rp 0 dan kurang dari total transaksi.']);
        }

        return $paidAmount;
    }

    private function persist(bool $checkout): void
    {
        $wasEditing = (bool) $this->editingId;

        if (! $wasEditing) {
            if ($this->sourceType !== 'sales_canvas') {
                $this->salesCanvasId = null;
            }

            if ($this->sourceType !== 'pre_order') {
                $this->preOrderId = null;
            }
        }

        $this->validate();

        foreach ($this->items as $index => $item) {
            if ((int) $item['discount_amount'] > ((int) $item['qty'] * (int) $item['unit_price'])) {
                throw ValidationException::withMessages(["items.$index.discount_amount" => 'Diskon tidak boleh melebihi nilai produk.']);
            }
        }

        $savedOrder = DB::transaction(function () {
            $totals = $this->totals();
            $order = $this->editingId
                ? SalesOrderModel::lockForUpdate()->findOrFail($this->editingId)
                : new SalesOrderModel;

            if ($order->exists) {
                $this->authorizeOrder($order);

                if (! $order->isEditable()) {
                    throw ValidationException::withMessages(['status' => $order->editLockReason()]);
                }

                $this->salesCanvasId = $order->sales_canvas_id;
                $this->preOrderId = $order->pre_order_id;
            }

            $salesCanvas = $this->salesCanvasId
                ? SalesCanvas::query()->lockForUpdate()->findOrFail($this->salesCanvasId)
                : null;
            $preOrder = $this->preOrderId
                ? PreOrder::query()->lockForUpdate()->findOrFail($this->preOrderId)
                : null;

            if ($salesCanvas && ! auth()->user()?->isSuperAdmin() && ! auth()->user()?->canPerform('sales.transaction.salesOrder', 'verify')) {
                $salesmanId = auth()->user()?->salesman()->where('is_active', true)->value('id');
                abort_unless($salesmanId && $salesCanvas->salesman_id === $salesmanId, 403);
            }

            if ($preOrder && ! auth()->user()?->isSuperAdmin() && ! $this->canManagePreOrders()) {
                abort_unless($preOrder->created_by === Auth::id(), 403);
            }

            if ($salesCanvas && $salesCanvas->id !== $order->sales_canvas_id
                && ($salesCanvas->status !== SalesCanvas::STATUS_CONFIRMED || $salesCanvas->salesOrder()->exists())) {
                throw ValidationException::withMessages([
                    'salesCanvasId' => 'Sales Kanvas harus berstatus dikonfirmasi dan belum digunakan pada Sales Order lain.',
                ]);
            }

            if ($preOrder && $preOrder->id !== $order->pre_order_id
                && (! in_array($preOrder->status, PreOrder::ORDERABLE_STATUSES, true) || $preOrder->salesOrder()->exists())) {
                throw ValidationException::withMessages([
                    'preOrderId' => 'Pre Order harus berstatus dikonfirmasi dan belum digunakan pada Sales Order lain.',
                ]);
            }

            if ($preOrder && (int) $this->customerId !== (int) $preOrder->customer_id) {
                throw ValidationException::withMessages([
                    'customerId' => 'Customer Sales Order dari Pre Order harus sama dengan customer Pre Order.',
                ]);
            }

            if ($preOrder && (int) $this->customerAddressId !== (int) $preOrder->customer_address_id) {
                throw ValidationException::withMessages([
                    'customerAddressId' => 'Alamat pengiriman Sales Order dari Pre Order harus sama dengan alamat Pre Order.',
                ]);
            }

            // DP SO bersumber Pre Order = DP terposting Pesanan Awal (tidak melebihi total SO).
            $dpAmount = $preOrder
                ? min($preOrder->posted_dp_amount, $totals['grand_total'])
                : (int) ($order->dp_amount ?? 0);

            $order->fill([
                'order_no' => $order->exists ? $order->order_no : $this->generateCode(),
                'date' => $this->date,
                'order_type' => $this->orderType,
                'sales_canvas_id' => $this->salesCanvasId,
                'pre_order_id' => $this->preOrderId,
                'salesman_id' => $salesCanvas?->salesman_id
                    ?? Customer::whereKey($this->customerId)->value('default_salesman_id'),
                'customer_id' => $this->customerId,
                'customer_address_id' => $this->customerAddressId,
                'is_taxed' => $this->tax,
                'tax_rate' => 11,
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount'],
                'tax_amount' => $totals['tax'],
                'grand_total' => $totals['grand_total'],
                'dp_amount' => $dpAmount,
                'amount_due' => max(0, $totals['grand_total'] - $dpAmount),
                'notes' => trim($this->notes) ?: null,
                'status' => 'draft',
                'created_by' => $order->exists ? $order->created_by : Auth::id(),
            ]);
            $order->save();

            if ($salesCanvas && $salesCanvas->status === SalesCanvas::STATUS_CONFIRMED) {
                $salesCanvas->update(['status' => SalesCanvas::STATUS_ORDERED]);
            }

            if ($preOrder && in_array($preOrder->status, PreOrder::ORDERABLE_STATUSES, true)) {
                $preOrder->update(['status' => PreOrder::STATUS_ORDERED]);
            }
            $order->items()->delete();

            foreach ($this->items as $item) {
                $gross = (int) $item['qty'] * (int) $item['unit_price'];
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'warehouse_id' => $item['warehouse_id'],
                    'unit_id' => $item['unit_id'],
                    'qty' => (int) $item['qty'],
                    'conversion' => (int) $item['conversion'],
                    'unit_price' => (int) $item['unit_price'],
                    'discount_amount' => (int) $item['discount_amount'],
                    'line_total' => $gross - (int) $item['discount_amount'],
                ]);
            }

            return $order;
        });

        if ($checkout) {
            $this->editingId = $savedOrder->id;
            $result = app(DirectSalesCheckoutService::class)->handle(
                $savedOrder->id,
                $this->paidAmount,
                $this->bankAccountId,
                $this->paymentMethod,
                (int) Auth::id(),
            );
            $this->resetForm();
            $this->showReceipt($savedOrder->id, $result['invoice']);

            return;
        }

        $this->resetForm();
        $this->dispatch('toast', message: $wasEditing ? 'Sales Order berhasil diperbarui.' : 'Sales Order berhasil dibuat.', type: 'success');
    }

    public function confirmDelete(int $id): void
    {
        $order = SalesOrderModel::findOrFail($id);
        $this->authorizeOrder($order);
        $this->deleteTargetId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if (! auth()->user()?->isSuperAdmin()) {
            $this->dispatch('toast', message: 'Hanya Super Admin yang dapat menghapus data.', type: 'error');

            return;
        }

        if (! $this->deleteTargetId) {
            return;
        }

        $order = SalesOrderModel::findOrFail($this->deleteTargetId);

        if (! $order->isEditable()) {
            $this->dispatch('toast', message: $order->editLockReason(), type: 'error');

            return;
        }

        $order->delete();
        $this->showDeleteModal = false;
        $this->deleteTargetId = null;
        $this->dispatch('toast', message: 'Sales Order berhasil dihapus.', type: 'success');
    }

    public function restore(int $id): void
    {
        if (! auth()->user()?->isSuperAdmin()) {
            $this->dispatch('toast', message: 'Hanya Super Admin yang dapat memulihkan data.', type: 'error');

            return;
        }

        SalesOrderModel::onlyTrashed()->findOrFail($id)->restore();
        $this->dispatch('toast', message: 'Sales Order berhasil dipulihkan.', type: 'success');
    }

    public function totals(): array
    {
        $subtotal = collect($this->items)->sum(fn (array $item) => (int) ($item['qty'] ?? 0) * (int) ($item['unit_price'] ?? 0));
        $discount = collect($this->items)->sum(fn (array $item) => (int) ($item['discount_amount'] ?? 0));
        $taxable = max(0, $subtotal - $discount);
        $tax = $this->tax ? (int) round($taxable * 0.11) : 0;

        return compact('subtotal', 'discount', 'tax') + ['grand_total' => $taxable + $tax];
    }

    public function openDetail(int $id): void
    {
        $order = SalesOrderModel::with(['salesCanvas', 'preOrder', 'customer', 'customerAddress', 'items.product', 'items.warehouse', 'items.unit'])->findOrFail($id);
        $this->authorizeOrder($order);
        $this->selectedOrder = $order;
        $this->showDetailModal = true;
    }

    public function openConfirmOrder(int $id): void
    {
        if (! auth()->user()?->canPerform('sales.transaction.salesOrder', 'verify')) {
            $this->dispatch('toast', message: 'Anda tidak memiliki izin untuk mengonfirmasi Pesanan Penjualan.', type: 'error');

            return;
        }
        $order = SalesOrderModel::findOrFail($id);
        if ($order->order_type === 'direct') {
            $this->dispatch('toast', message: 'Penjualan Langsung harus diproses melalui Checkout.', type: 'error');

            return;
        }
        if ($order->status !== 'draft') {
            $this->dispatch('toast', message: 'Hanya Pesanan Penjualan berstatus Draf yang dapat dikonfirmasi.', type: 'error');

            return;
        }
        $this->confirmTargetId = $id;
        $this->showConfirmModal = true;
    }

    public function confirmOrder(): void
    {
        if (! auth()->user()?->canPerform('sales.transaction.salesOrder', 'verify')) {
            $this->dispatch('toast', message: 'Anda tidak memiliki izin untuk mengonfirmasi Pesanan Penjualan.', type: 'error');

            return;
        }
        if (! $this->confirmTargetId) {
            return;
        }
        DB::transaction(function () {
            $order = SalesOrderModel::lockForUpdate()->findOrFail($this->confirmTargetId);
            if ($order->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Pesanan Penjualan sudah diproses.']);
            }
            $this->assertStockAvailable($order);
            $customer = Customer::lockForUpdate()->findOrFail($order->customer_id);
            app(CustomerCreditService::class)->assertAvailable($customer, (int) $order->amount_due);
            $order->forceFill(['status' => SalesOrderModel::STATUS_CONFIRMED, 'verified_at' => now(), 'verified_by' => Auth::id()])->save();
        });
        $this->showConfirmModal = false;
        $this->confirmTargetId = null;
        $this->dispatch('toast', message: 'Pesanan Penjualan berhasil dikonfirmasi.', type: 'success');
    }

    /**
     * SO hanya bisa dikonfirmasi bila stok fisik (on hand) dan stok yang belum dibooking SO
     * terkonfirmasi lain (AFS) cukup untuk seluruh barang per gudang.
     */
    private function assertStockAvailable(SalesOrderModel $order): void
    {
        $order->loadMissing(['items.product.baseUnit', 'items.warehouse']);
        $stock = app(AvailableForSalesService::class);
        $formatter = app(StockQuantityFormatter::class);

        $shortages = $order->items
            ->groupBy(fn ($item) => $item->product_id.'-'.$item->warehouse_id)
            ->map(function ($items) use ($order, $stock, $formatter) {
                $first = $items->first();
                $needed = (int) $items->sum(fn ($item) => (int) $item->qty * (int) $item->conversion);
                $onHand = $stock->quantityOnHand($first->product_id, $first->warehouse_id);
                $available = $stock->availableToConfirm($first->product_id, $first->warehouse_id, $order->id);

                if ($needed <= min($onHand, $available)) {
                    return null;
                }

                return sprintf(
                    '%s di %s: butuh %s, stok fisik %s, AFS %s',
                    $first->product?->name ?? '-',
                    $first->warehouse?->name ?? '-',
                    $formatter->format($first->product, $needed),
                    $formatter->format($first->product, $onHand),
                    $formatter->format($first->product, max(0, $available)),
                );
            })
            ->filter()
            ->values();

        if ($shortages->isNotEmpty()) {
            throw ValidationException::withMessages([
                'stock' => 'Stok tidak cukup untuk mengonfirmasi Pesanan Penjualan. '.$shortages->implode('; ').'.',
            ]);
        }
    }

    public function confirmCancelOrder(int $id): void
    {
        if (! auth()->user()?->canCancelTransactions()) {
            $this->dispatch('toast', message: 'Anda tidak memiliki izin untuk membatalkan Pesanan Penjualan.', type: 'error');

            return;
        }

        $order = SalesOrderModel::findOrFail($id);

        if (! $order->canBeCancelled()) {
            $this->dispatch('toast', message: $order->cancelLockReason(), type: 'error');

            return;
        }

        $this->cancelOrderTargetId = $id;
        $this->showCancelOrderModal = true;
    }

    public function closeCancelOrder(): void
    {
        $this->showCancelOrderModal = false;
        $this->cancelOrderTargetId = null;
    }

    /**
     * Batalkan SO selama belum ada Surat Jalan. Booking stok otomatis lepas, dan Pesanan Awal /
     * Sales Kanvas sumbernya kembali bisa dipakai untuk SO baru.
     */
    public function cancelOrder(): void
    {
        if (! auth()->user()?->canCancelTransactions()) {
            $this->dispatch('toast', message: 'Anda tidak memiliki izin untuk membatalkan Pesanan Penjualan.', type: 'error');

            return;
        }

        if (! $this->cancelOrderTargetId) {
            return;
        }

        $error = DB::transaction(function () {
            $order = SalesOrderModel::lockForUpdate()->findOrFail($this->cancelOrderTargetId);

            if (! $order->canBeCancelled()) {
                return $order->cancelLockReason();
            }

            $order->update(['status' => SalesOrderModel::STATUS_CANCELLED]);

            if ($order->pre_order_id) {
                PreOrder::find($order->pre_order_id)?->releaseFromSalesOrder();
            }

            if ($order->sales_canvas_id) {
                SalesCanvas::whereKey($order->sales_canvas_id)
                    ->where('status', SalesCanvas::STATUS_ORDERED)
                    ->update(['status' => SalesCanvas::STATUS_CONFIRMED]);
            }

            return null;
        });

        $this->closeCancelOrder();

        if ($error) {
            $this->dispatch('toast', message: $error, type: 'error');

            return;
        }

        $this->showDetailModal = false;
        $this->selectedOrder = null;
        $this->dispatch('toast', message: 'Pesanan Penjualan berhasil dibatalkan.', type: 'success');
    }

    private function canManagePreOrders(): bool
    {
        $user = auth()->user();

        return $user?->canPerform('sales.transaction.salesPreOrder', 'confirm')
            || $user?->canPerform('sales.transaction.salesPreOrder', 'convert')
            || $user?->canPerform('sales.transaction.salesPreOrder', 'delete');
    }

    private function authorizeOrder(SalesOrderModel $order): void
    {
        if (auth()->user()?->isSuperAdmin() || auth()->user()?->canPerform('sales.transaction.salesOrder', 'verify')) {
            return;
        }

        $salesmanId = auth()->user()?->salesman()->where('is_active', true)->value('id');
        $ownsConvertedOrder = $order->salesman_id === $salesmanId;

        abort_unless($ownsConvertedOrder || $order->created_by === Auth::id(), 403);
    }

    private function makeItem(
        Product $product,
        ?int $warehouseId = null,
        ?int $unitId = null,
        int $qty = 1,
        ?int $unitPrice = null,
        int $discountAmount = 0,
    ): array {
        $product->loadMissing(['prices.unit', 'baseUnit']);
        $price = $product->prices->firstWhere('unit_id', $unitId) ?? $product->prices->first();
        $warehouseId ??= Warehouse::query()->orderBy('id')->value('id');
        $stock = $warehouseId
            ? app(AvailableForSalesService::class)->available($product->id, $warehouseId, $this->editingId)
            : 0;

        return [
            'product_id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'warehouse_id' => $warehouseId,
            'unit_id' => $price?->unit_id,
            'conversion' => (int) ($price?->conversion ?? 1),
            'qty' => $qty,
            'unit_price' => $unitPrice ?? (int) ($price?->price ?? 0),
            'discount_amount' => $discountAmount,
            'stock_available' => $stock,
            'stock_available_display' => app(StockQuantityFormatter::class)->format($product, $stock),
            'base_unit_name' => $product->baseUnit?->name ?? '-',
            'unit_options' => $product->prices->map(fn ($item) => [
                'unit_id' => $item->unit_id,
                'unit_name' => $item->unit?->name ?? '-',
                'unit_code' => $item->unit?->code,
                'conversion' => (int) $item->conversion,
            ])->values()->all(),
        ];
    }

    private function loadSource(SalesCanvas|PreOrder $source): void
    {
        $this->customerId = $source->customer_id;
        $this->customerAddressId = $source->customer_address_id;
        $this->tax = $source->is_taxed;
        $this->notes = $source->notes ?? '';
        $this->items = $source->items->map(fn ($item) => $this->makeItem(
            $item->product,
            $item->warehouse_id,
            $item->unit_id,
            $item->qty,
            $item->unit_price,
            $item->discount_amount,
        ))->values()->all();
    }

    private function refreshItemStock(int $index): void
    {
        $item = $this->items[$index];
        $stock = $item['warehouse_id']
            ? app(AvailableForSalesService::class)->available(
                (int) $item['product_id'],
                (int) $item['warehouse_id'],
                $this->editingId,
            )
            : 0;
        $this->items[$index]['stock_available'] = $stock;
        $this->items[$index]['stock_available_display'] = app(StockQuantityFormatter::class)->formatUnits(
            $stock,
            collect($item['unit_options'])->map(fn (array $unit) => [
                'conversion' => $unit['conversion'],
                'code' => $unit['unit_code'] ?? null,
                'name' => $unit['unit_name'],
            ]),
        );
    }

    private function resetForm(): void
    {
        $this->reset(['showModal', 'showProductModal', 'showDeleteModal', 'editingId', 'deleteTargetId', 'orderNo', 'salesCanvasId', 'preOrderId', 'customerId', 'customerAddressId', 'tax', 'notes', 'items', 'productSearch', 'categoryFilter', 'selectedProductIds', 'scanCode', 'bankAccountId', 'paidAmount', 'dpAmount']);
        $this->date = now()->format('Y-m-d');
        $this->orderType = 'regular';
        $this->sourceType = 'manual';
        $this->scanWarehouseId = Warehouse::query()->orderBy('id')->value('id');
        $this->paymentMode = 'paid';
        $this->paymentMethod = 'Tunai';
        $this->resetErrorBag();
    }

    private function generateCode(): string
    {
        $prefix = ($this->orderType === 'direct' ? 'SO-L-' : 'SO-M-').now()->format('ym').'-';
        // Ambil nomor terakhir, bukan jumlah baris: jumlah baris bisa menabrak
        // nomor yang sudah ada kalau ada data terhapus permanen di tengah urutan.
        $last = SalesOrderModel::withTrashed()->where('order_no', 'like', $prefix.'%')->orderByDesc('order_no')->value('order_no');
        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Ringkasan plafon customer yang sedang dipilih di form (untuk info sebelum konfirmasi).
     */
    private function creditSummaryFor(?int $customerId): ?array
    {
        if (! $customerId) {
            return null;
        }

        $customer = Customer::find($customerId);

        return $customer ? app(CustomerCreditService::class)->summary($customer) : null;
    }

    /**
     * Ringkasan plafon + nilai pesanan yang akan dikonfirmasi (ditampilkan di modal konfirmasi).
     */
    private function confirmCreditSummary(): ?array
    {
        if (! $this->showConfirmModal || ! $this->confirmTargetId) {
            return null;
        }

        $order = SalesOrderModel::with('customer')->find($this->confirmTargetId);

        return $order?->customer
            ? app(CustomerCreditService::class)->summary($order->customer, (int) $order->amount_due)
            : null;
    }

    /**
     * Pesanan yang sedang di-checkout dari daftar (untuk ringkasan di modal checkout).
     */
    private function checkoutOrder(): ?SalesOrderModel
    {
        if (! $this->showCheckoutModal || ! $this->checkoutTargetId) {
            return null;
        }

        return SalesOrderModel::with(['customer', 'items'])->find($this->checkoutTargetId);
    }

    /**
     * Sisa tagihan setelah checkout berdasarkan jenis pembayaran yang dipilih.
     */
    private function remainingAfterCheckout(int $total): int
    {
        return max(0, $total - match ($this->paymentMode) {
            'paid' => $total,
            'credit' => 0,
            default => $this->paidAmount,
        });
    }

    public function render()
    {
        $checkoutOrder = $this->checkoutOrder();
        $checkoutRemaining = $checkoutOrder ? $this->remainingAfterCheckout((int) $checkoutOrder->grand_total) : 0;
        $currentSalesmanId = auth()->user()?->salesman()->where('is_active', true)->value('id');
        $salesOrders = SalesOrderModel::query()
            ->with(['salesCanvas', 'preOrder', 'customer', 'salesInvoice'])
            ->when(! auth()->user()->isSuperAdmin() && ! auth()->user()->canPerform('sales.transaction.salesOrder', 'verify'), fn (Builder $query) => $query->where(function (Builder $query) use ($currentSalesmanId) {
                $query->where('created_by', Auth::id())
                    ->orWhere('salesman_id', $currentSalesmanId ?? 0)
                    ->orWhereHas('salesCanvas', fn (Builder $canvas) => $canvas->where('salesman_id', $currentSalesmanId ?? 0));
            }))
            ->when($this->showTrashed, fn (Builder $query) => $query->withTrashed())
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('status', $this->statusFilter))
            ->when($this->dateFrom !== '', fn (Builder $query) => $query->whereDate('date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn (Builder $query) => $query->whereDate('date', '<=', $this->dateTo))
            ->when($this->search !== '', function (Builder $query) {
                $query->where(function (Builder $query) {
                    $query->where('order_no', 'like', '%'.$this->search.'%')
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'like', '%'.$this->search.'%'));
                });
            })
            ->latest('date')
            ->latest('id')
            ->paginate($this->perPage);

        return view('livewire.sales.transaction.sales-order', [
            'salesOrders' => $salesOrders,
            'salesCanvases' => SalesCanvas::query()
                ->when(! auth()->user()->isSuperAdmin() && ! auth()->user()->canPerform('sales.transaction.salesOrder', 'verify'), fn (Builder $query) => $query->where('salesman_id', $currentSalesmanId ?? 0))
                ->where(function (Builder $query) {
                    $query->where(function (Builder $query) {
                        $query->where('status', SalesCanvas::STATUS_CONFIRMED)
                            ->whereDoesntHave('salesOrder');
                    });

                    if ($this->salesCanvasId) {
                        $query->orWhere('id', $this->salesCanvasId);
                    }
                })
                ->latest('date')
                ->latest('id')
                ->get(),
            'preOrders' => PreOrder::query()
                ->when(! auth()->user()->isSuperAdmin() && ! $this->canManagePreOrders(), fn (Builder $query) => $query->where('created_by', Auth::id()))
                ->where(function (Builder $query) {
                    $query->where(function (Builder $query) {
                        $query->whereIn('status', PreOrder::ORDERABLE_STATUSES)
                            ->whereDoesntHave('salesOrder');
                    });

                    if ($this->preOrderId) {
                        $query->orWhere('id', $this->preOrderId);
                    }
                })
                ->latest('date')
                ->latest('id')
                ->get(),
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'creditSummary' => $this->creditSummaryFor($this->customerId),
            'confirmCreditSummary' => $this->confirmCreditSummary(),
            'checkoutOrder' => $checkoutOrder,
            'checkoutRemaining' => $checkoutRemaining,
            'checkoutCreditSummary' => $checkoutOrder?->customer
                ? app(CustomerCreditService::class)->summary($checkoutOrder->customer, $checkoutRemaining)
                : null,
            'customerAddresses' => CustomerAddress::where('customer_id', $this->customerId)->orderByDesc('is_primary')->orderBy('label')->get(),
            'warehouses' => Warehouse::orderBy('name')->get(),
            'products' => Product::with('category')->active()
                ->whereHas('prices')
                ->when($this->productSearch, fn (Builder $query) => $query->where(fn (Builder $product) => $product->where('name', 'like', '%'.$this->productSearch.'%')->orWhere('sku', 'like', '%'.$this->productSearch.'%')))
                ->when($this->categoryFilter, fn (Builder $query) => $query->where('category_id', $this->categoryFilter))
                ->orderBy('name')->limit(50)->get(),
            'categories' => ProductCategory::orderBy('name')->get(),
            'bankAccounts' => BankAccount::with('chartOfAccount')->where('is_active', true)->orderBy('name')->get(),
            'totals' => $this->totals(),
        ]);
    }
}
