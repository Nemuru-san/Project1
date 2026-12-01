<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Faktur Retur atas faktur yang sudah (sebagian) dibayar: nilai retur mengurangi sisa piutang dulu,
 * kelebihannya dikembalikan tunai ke pelanggan dari rekening Kas/Bank yang dipilih.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_return_invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('refund_amount')->default(0)->after('grand_total');
            $table->foreignId('refund_bank_account_id')->nullable()->after('refund_amount')
                ->constrained('bank_accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sales_return_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('refund_bank_account_id');
            $table->dropColumn('refund_amount');
        });
    }
};
