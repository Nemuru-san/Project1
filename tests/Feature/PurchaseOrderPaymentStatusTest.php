<?php

use App\Livewire\Purchasing\Transaction\PurchaseOrder as PurchaseOrderComponent;
use App\Models\GoodsReceive;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductPrice;
use App\Models\ProductUnit;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Livewire\Livewire;

/**
 * PO 10 pcs @10.000 dengan satu GR per elemen $receipts: [qty, status GR].
 */
function paymentStatusPurchaseOrder(User $user, array $receipts, string $status): PurchaseOrder
{
    $supplier = Supplier::create(['code' => 'SUP-'.uniqid(), 'name' => 'Pemasok', 'address' => 'A', 'contact' => 'C', 'created_by' => (string) $user->id]);
    $category = ProductCategory::create(['code' => 'CAT-'.uniqid(), 'name' => 'Kategori']);
    $unit = ProductUnit::create(['code' => 'PCS-'.uniqid(), 'name' => 'Pcs']);
    $product = Product::create(['name' => 'Produk', 'sku' => 'SKU-'.uniqid(), 'category_id' => $category->id, 'created_by' => (string) $user->id]);
    $price = ProductPrice::create(['product_id' => $product->id, 'unit_id' => $unit->id, 'conversion' => 1, 'price' => 10000]);
    $warehouse = Warehouse::create(['name' => 'WH-'.uniqid(), 'desc' => 'Gudang', 'address' => 'X']);

    $purchaseOrder = PurchaseOrder::create([
        'code' => 'PO-'.uniqid(), 'date' => now()->toDateString(), 'supplier_id' => $supplier->id,
        'user_id' => $user->id, 'total_price' => 100000, 'tax' => false, 'ppn' => 0,
        'gross' => 100000, 'nett' => 100000, 'status' => $status,
    ]);
    $purchaseOrderItem = $purchaseOrder->items()->create([
        'product_id' => $product->id, 'price_id' => $price->id, 'unit_id' => $unit->id, 'qty' => 10,
        'price' => 10000, 'conversion' => 1, 'qty_base' => 10, 'total_harga' => 100000, 'disc' => 0,
    ]);

    foreach ($receipts as [$qty, $receiptStatus]) {
        $goodsReceive = GoodsReceive::create([
            'code' => 'GR-'.uniqid(), 'date' => now()->toDateString(), 'supplier_id' => $supplier->id,
            'purchase_order_id' => $purchaseOrder->id, 'status' => $receiptStatus, 'created_by' => $user->id,
        ]);
        $goodsReceive->items()->create([
            'purchase_order_item_id' => $purchaseOrderItem->id, 'product_id' => $product->id,
            'warehouse_id' => $warehouse->id, 'unit_id' => $unit->id, 'conversion' => 1,
            'qty_order' => 10, 'qty_received' => $qty, 'qty_outstanding' => 10 - $qty, 'qty_base' => $qty,
        ]);
    }

    return $purchaseOrder;
}

function paymentStatusInvoice(PurchaseOrder $purchaseOrder, int $grandTotal, int $paid, int $remaining, string $paymentStatus): PurchaseInvoice
{
    return PurchaseInvoice::create([
        'code' => 'PIV-'.uniqid(), 'date' => now()->toDateString(), 'supplier_id' => $purchaseOrder->supplier_id,
        'purchase_order_id' => $purchaseOrder->id, 'sub_total' => $grandTotal, 'discount_total' => 0, 'tax' => false,
        'tax_amount' => 0, 'grand_total' => $grandTotal, 'paid_amount' => $paid, 'remaining_amount' => $remaining,
        'status' => PurchaseInvoice::STATUS_POSTED, 'payment_status' => $paymentStatus, 'created_by' => $purchaseOrder->user_id,
    ]);
}

beforeEach(function () {
    $role = Role::create(['name' => 'Purchasing Payment Status', 'permissions' => ['*']]);
    $this->user = User::factory()->for($role)->create();
    $this->actingAs($this->user);
});

it('menjadikan PO Paid saat ditutup jika barang yang diterima sudah difakturkan dan dibayar lunas', function () {
    // Pesan 10, diterima 4, faktur 40.000 lunas.
    $purchaseOrder = paymentStatusPurchaseOrder($this->user, [[4, GoodsReceive::STATUS_INVOICED]], PurchaseOrder::STATUS_PARTIALLY_RECEIVED);
    paymentStatusInvoice($purchaseOrder, 40000, 40000, 0, PurchaseInvoice::PAYMENT_PAID);

    // Sebelum ditutup sisa 6 pcs masih ditunggu.
    $purchaseOrder->refreshPaymentStatus();
    expect($purchaseOrder->fresh()->status)->toBe(PurchaseOrder::STATUS_PARTIAL_PAID);

    Livewire::test(PurchaseOrderComponent::class)
        ->call('confirmClose', $purchaseOrder->id)
        ->call('closeOrder');

    expect($purchaseOrder->fresh())
        ->isClosed()->toBeTrue()
        ->status->toBe(PurchaseOrder::STATUS_PAID);
});

it('menjadikan PO Paid jika sisa utang faktur habis dikurangi retur', function () {
    // Faktur 100.000, dibayar 80.000, sisanya 20.000 lunas lewat kredit retur.
    $purchaseOrder = paymentStatusPurchaseOrder($this->user, [[10, GoodsReceive::STATUS_INVOICED]], PurchaseOrder::STATUS_RECEIVED);
    paymentStatusInvoice($purchaseOrder, 100000, 80000, 0, PurchaseInvoice::PAYMENT_PAID);

    $purchaseOrder->refreshPaymentStatus();

    expect($purchaseOrder->fresh()->status)->toBe(PurchaseOrder::STATUS_PAID);
});

it('tetap Partial Paid selama masih ada Penerimaan Barang yang belum difakturkan', function () {
    $purchaseOrder = paymentStatusPurchaseOrder($this->user, [
        [6, GoodsReceive::STATUS_INVOICED],
        [4, GoodsReceive::STATUS_RECEIVED],
    ], PurchaseOrder::STATUS_RECEIVED);
    paymentStatusInvoice($purchaseOrder, 60000, 60000, 0, PurchaseInvoice::PAYMENT_PAID);

    $purchaseOrder->refreshPaymentStatus();

    expect($purchaseOrder->fresh()->status)->toBe(PurchaseOrder::STATUS_PARTIAL_PAID);
});

it('tetap Partial Paid selama masih ada faktur yang belum lunas', function () {
    $purchaseOrder = paymentStatusPurchaseOrder($this->user, [
        [6, GoodsReceive::STATUS_INVOICED],
        [4, GoodsReceive::STATUS_INVOICED],
    ], PurchaseOrder::STATUS_RECEIVED);
    paymentStatusInvoice($purchaseOrder, 60000, 60000, 0, PurchaseInvoice::PAYMENT_PAID);
    paymentStatusInvoice($purchaseOrder, 40000, 0, 40000, PurchaseInvoice::PAYMENT_UNPAID);

    $purchaseOrder->refreshPaymentStatus();

    expect($purchaseOrder->fresh()->status)->toBe(PurchaseOrder::STATUS_PARTIAL_PAID);
});

it('mengembalikan status penerimaan saat seluruh pembayaran dibatalkan', function () {
    $purchaseOrder = paymentStatusPurchaseOrder($this->user, [[10, GoodsReceive::STATUS_INVOICED]], PurchaseOrder::STATUS_PAID);
    paymentStatusInvoice($purchaseOrder, 100000, 0, 100000, PurchaseInvoice::PAYMENT_UNPAID);

    $purchaseOrder->refreshPaymentStatus();

    expect($purchaseOrder->fresh()->status)->toBe(PurchaseOrder::STATUS_RECEIVED);
});

it('tidak mengubah status PO yang ditutup tanpa pembayaran', function () {
    $purchaseOrder = paymentStatusPurchaseOrder($this->user, [[4, GoodsReceive::STATUS_RECEIVED]], PurchaseOrder::STATUS_PARTIALLY_RECEIVED);

    Livewire::test(PurchaseOrderComponent::class)
        ->call('confirmClose', $purchaseOrder->id)
        ->call('closeOrder');

    expect($purchaseOrder->fresh()->status)->toBe(PurchaseOrder::STATUS_PARTIALLY_RECEIVED);
});
