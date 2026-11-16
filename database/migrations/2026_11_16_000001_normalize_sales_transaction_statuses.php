<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Samakan status transaksi penjualan dengan alur baru:
 * - Sales Kanvas / Pesanan Awal: sales_order -> ordered, Pesanan Awal dengan DP terposting -> paid
 * - Pesanan Penjualan: verified -> confirmed, processing/completed -> shipped
 * - Surat Jalan: shipped -> confirmed
 * - Faktur Penjualan: Confirmed -> Paid / Partial Paid sesuai pembayaran
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('sales_canvases')->where('status', 'sales_order')->update(['status' => 'ordered']);
        DB::table('pre_orders')->where('status', 'sales_order')->update(['status' => 'ordered']);

        $paidPreOrderIds = DB::table('ar_dp_payment_allocations')
            ->join('ar_dp_payments', 'ar_dp_payments.id', '=', 'ar_dp_payment_allocations.ar_dp_payment_id')
            ->where('ar_dp_payments.status', 'Posted')
            ->whereNull('ar_dp_payments.deleted_at')
            ->distinct()
            ->pluck('ar_dp_payment_allocations.pre_order_id');
        DB::table('pre_orders')->where('status', 'confirmed')->whereIn('id', $paidPreOrderIds)->update(['status' => 'paid']);

        DB::table('sales_orders')->where('status', 'verified')->update(['status' => 'confirmed']);
        DB::table('sales_orders')->whereIn('status', ['processing', 'completed'])->update(['status' => 'shipped']);

        DB::table('delivery_orders')->where('status', 'shipped')->update(['status' => 'confirmed']);

        DB::table('sales_invoices')->where('status', 'Confirmed')->where('amount_due', '<=', 0)->update(['status' => 'Paid']);
        DB::table('sales_invoices')->where('status', 'Confirmed')->where('paid_amount', '>', 0)->update(['status' => 'Partial Paid']);
    }

    public function down(): void
    {
        DB::table('sales_invoices')->whereIn('status', ['Paid', 'Partial Paid'])->update(['status' => 'Confirmed']);

        DB::table('delivery_orders')->where('status', 'confirmed')->update(['status' => 'shipped']);
        DB::table('delivery_orders')->where('status', 'partial_invoiced')->update(['status' => 'invoiced']);

        DB::table('sales_orders')->where('status', 'shipped')->update(['status' => 'processing']);
        DB::table('sales_orders')->where('status', 'confirmed')->update(['status' => 'verified']);

        DB::table('pre_orders')->where('status', 'paid')->update(['status' => 'confirmed']);
        DB::table('pre_orders')->where('status', 'ordered')->update(['status' => 'sales_order']);
        DB::table('pre_orders')->where('status', 'cancelled')->update(['status' => 'confirmed']);
        DB::table('sales_canvases')->where('status', 'ordered')->update(['status' => 'sales_order']);
        DB::table('sales_canvases')->where('status', 'cancelled')->update(['status' => 'confirmed']);
    }
};
