<?php

use App\Livewire\Sales\Transaction\PreOrder as PreOrderComponent;
use App\Livewire\Sales\Transaction\SalesCanvas as SalesCanvasComponent;
use App\Models\ArDpPayment;
use App\Models\BankAccount;
use App\Models\ChartOfAccount;
use App\Models\Customer;
use App\Models\PreOrder;
use App\Models\Role;
use App\Models\SalesCanvas;
use App\Models\SalesInvoice;
use App\Models\Salesman;
use App\Models\SalesOrder;
use App\Models\User;
use Livewire\Livewire;

function salesStatusAdmin(): User
{
    $role = Role::firstOrCreate(['name' => 'Super Admin'], ['permissions' => ['*']]);

    return User::factory()->for($role)->create();
}

function salesStatusCanvas(User $user, string $status): SalesCanvas
{
    $salesman = Salesman::create(['code' => fake()->unique()->bothify('SM-###'), 'name' => 'Sales', 'user_id' => $user->id, 'is_active' => true]);

    return SalesCanvas::create([
        'canvas_no' => fake()->unique()->bothify('CNV-####'), 'date' => '2026-11-16', 'salesman_id' => $salesman->id,
        'customer_id' => Customer::factory()->create()->id, 'subtotal' => 10000, 'discount_total' => 0,
        'tax_amount' => 0, 'grand_total' => 10000, 'status' => $status, 'created_by' => $user->id,
    ]);
}

function salesStatusPreOrder(User $user, string $status): PreOrder
{
    return PreOrder::create([
        'pre_order_no' => fake()->unique()->bothify('PRE-####'), 'date' => '2026-11-16',
        'customer_id' => Customer::factory()->create()->id, 'subtotal' => 100000, 'discount_total' => 0,
        'tax_amount' => 0, 'grand_total' => 100000, 'dp_amount' => 50000,
        'dp_payment_status' => PreOrder::DP_STATUS_UNPAID, 'status' => $status, 'created_by' => $user->id,
    ]);
}

function salesStatusPostDp(PreOrder $preOrder, User $user, int $amount): void
{
    $coa = ChartOfAccount::updateOrCreate(['code' => '1120'], ['name' => 'Bank', 'type' => 'Asset', 'normal_balance' => 'Debit', 'is_postable' => true, 'is_active' => true]);
    $bank = BankAccount::create(['name' => 'Bank', 'bank_name' => 'Bank', 'account_number' => fake()->unique()->numerify('######'), 'account_holder' => 'ERP', 'chart_of_account_id' => $coa->id, 'is_active' => true]);
    $payment = ArDpPayment::create([
        'code' => fake()->unique()->bothify('ARDP-####'), 'payment_date' => '2026-11-16', 'pre_order_id' => $preOrder->id,
        'customer_id' => $preOrder->customer_id, 'bank_account_id' => $bank->id, 'amount' => $amount,
        'status' => ArDpPayment::STATUS_POSTED, 'created_by' => $user->id,
    ]);
    $payment->allocations()->create(['pre_order_id' => $preOrder->id, 'amount' => $amount]);
    $preOrder->syncDpPaymentStatus();
}

it('membatalkan Sales Kanvas yang belum masuk SO', function () {
    $admin = salesStatusAdmin();
    $this->actingAs($admin);
    $canvas = salesStatusCanvas($admin, SalesCanvas::STATUS_CONFIRMED);

    Livewire::test(SalesCanvasComponent::class)
        ->call('confirmCancelCanvas', $canvas->id)
        ->assertSet('showCancelModal', true)
        ->call('cancelCanvas')
        ->assertDispatched('toast', type: 'success');

    expect($canvas->fresh()->status)->toBe(SalesCanvas::STATUS_CANCELLED)
        ->and($canvas->fresh()->statusLabel())->toBe('Dibatalkan');
});

it('menolak pembatalan Sales Kanvas berstatus Ordered', function () {
    $admin = salesStatusAdmin();
    $this->actingAs($admin);
    $canvas = salesStatusCanvas($admin, SalesCanvas::STATUS_ORDERED);

    Livewire::test(SalesCanvasComponent::class)
        ->call('confirmCancelCanvas', $canvas->id)
        ->assertSet('showCancelModal', false)
        ->assertDispatched('toast', type: 'error');

    expect($canvas->fresh()->status)->toBe(SalesCanvas::STATUS_ORDERED);
});

it('mengubah Pesanan Awal menjadi Paid saat DP terposting dan kembali saat SO dibatalkan', function () {
    $admin = salesStatusAdmin();
    $preOrder = salesStatusPreOrder($admin, PreOrder::STATUS_CONFIRMED);

    salesStatusPostDp($preOrder, $admin, 20000);
    expect($preOrder->fresh()->status)->toBe(PreOrder::STATUS_PAID)
        ->and($preOrder->fresh()->dp_payment_status)->toBe(PreOrder::DP_STATUS_PARTIAL_PAID);

    $preOrder->update(['status' => PreOrder::STATUS_ORDERED]);
    $preOrder->fresh()->releaseFromSalesOrder();
    expect($preOrder->fresh()->status)->toBe(PreOrder::STATUS_PAID);
});

it('membatalkan Pesanan Awal tanpa DP dan menolak yang sudah ada DP terposting', function () {
    $admin = salesStatusAdmin();
    $this->actingAs($admin);
    $draft = salesStatusPreOrder($admin, PreOrder::STATUS_DRAFT);
    $paid = salesStatusPreOrder($admin, PreOrder::STATUS_CONFIRMED);
    salesStatusPostDp($paid, $admin, 50000);

    Livewire::test(PreOrderComponent::class)
        ->call('confirmCancelPreOrder', $draft->id)
        ->call('cancelPreOrder')
        ->assertDispatched('toast', type: 'success')
        ->call('confirmCancelPreOrder', $paid->id)
        ->assertSet('showCancelModal', false)
        ->assertDispatched('toast', message: 'Pesanan Awal sudah memiliki DP terposting. Batalkan pembayaran DP terlebih dahulu.', type: 'error');

    expect($draft->fresh()->status)->toBe(PreOrder::STATUS_CANCELLED)
        ->and($paid->fresh()->status)->toBe(PreOrder::STATUS_PAID);
});

it('menghitung status Partial Paid dan Paid pada Faktur Penjualan', function () {
    $admin = salesStatusAdmin();
    $customer = Customer::factory()->create();
    $order = SalesOrder::create([
        'order_no' => 'SO-STATUS-1', 'date' => '2026-11-16', 'customer_id' => $customer->id, 'subtotal' => 100000,
        'grand_total' => 100000, 'amount_due' => 100000, 'status' => SalesOrder::STATUS_SHIPPED, 'created_by' => $admin->id,
    ]);
    $invoice = SalesInvoice::create([
        'invoice_no' => 'INV-STATUS-1', 'invoice_date' => '2026-11-16', 'sales_order_id' => $order->id,
        'customer_id' => $customer->id, 'subtotal' => 100000, 'discount_total' => 0, 'tax_amount' => 0,
        'grand_total' => 100000, 'dp_amount' => 0, 'paid_amount' => 0, 'amount_due' => 100000,
        'status' => SalesInvoice::STATUS_DRAFT, 'created_by' => $admin->id,
    ]);

    $invoice->update(['paid_amount' => 40000, 'amount_due' => 60000]);
    $invoice->refreshPaymentStatus();
    expect($invoice->status)->toBe(SalesInvoice::STATUS_DRAFT);

    $invoice->update(['status' => SalesInvoice::STATUS_CONFIRMED]);
    $invoice->refreshPaymentStatus();
    expect($invoice->status)->toBe(SalesInvoice::STATUS_PARTIAL_PAID);

    $invoice->update(['paid_amount' => 100000, 'amount_due' => 0]);
    $invoice->refreshPaymentStatus();
    expect($invoice->status)->toBe(SalesInvoice::STATUS_PAID);

    $invoice->update(['paid_amount' => 0, 'amount_due' => 100000]);
    $invoice->refreshPaymentStatus();
    expect($invoice->status)->toBe(SalesInvoice::STATUS_CONFIRMED);
});
