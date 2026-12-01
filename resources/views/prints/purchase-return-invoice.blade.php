<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>{{ $invoice->credit_note_no }}</title>
    <style>
        @page {
            size: auto;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #222;
            margin: 32px
        }

        h1 {
            font-size: 20px
        }

        .meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 20px
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        th,
        td {
            border: 1px solid #aaa;
            padding: 8px
        }

        th {
            background: #eee
        }

        .right {
            text-align: right
        }

        .total {
            margin-left: auto;
            width: 300px;
            margin-top: 16px
        }

        .total div {
            display: flex;
            justify-content: space-between;
            padding: 4px
        }

        @media print {
            html,
            body {
                width: 100%;
                height: 14cm;
            }

            body {
                margin: 0;
                padding: .18in .35in;
                overflow: hidden;
            }

            table,
            tr,
            .total {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            button {
                display: none
            }
        }
    </style>
</head>

<body>
    <button onclick="printWithQZTray()">Cetak (QZ Tray)</button>
    <button onclick="window.print()" style="background: #666; color: #fff;">Cetak via Browser</button>
    <h1>FAKTUR RETUR PEMBELIAN</h1>
    <div class="meta">
        <div><b>Nomor Kredit:</b> {{ $invoice->credit_note_no }}</div>
        <div><b>Tanggal:</b> {{ $invoice->invoice_date?->format('d/m/Y') }}</div>
        <div><b>Nomor Supplier:</b> {{ $invoice->supplier_credit_no ?: '-' }}</div>
        <div><b>Supplier:</b> {{ $invoice->supplier?->name }}</div>
        <div><b>Faktur Pembelian:</b> {{ $invoice->purchaseInvoice?->code }}</div>
        <div><b>Retur:</b> {{ $invoice->purchaseReturn?->return_no }}</div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Produk</th>
                <th class="right">Qty</th>
                <th class="right">Harga</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->purchaseReturn->items as $item)
                <tr>
                    <td>{{ $item->product?->name }}</td>
                    <td class="right">{{ $item->qty }} {{ $item->unit?->name }}</td>
                    <td class="right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="total">
        <div><span>Subtotal</span><b>Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</b></div>
        <div><span>PPN</span><b>Rp {{ number_format($invoice->tax_amount, 0, ',', '.') }}</b></div>
        <div><span>Total Kredit</span><b>Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</b></div>
        @if ($invoice->refund_amount > 0)
            <div><span>Mengurangi Utang</span><span>Rp {{ number_format($invoice->payableAmount(), 0, ',', '.') }}</span></div>
            <div><span>Refund Tunai Diterima</span><b>Rp {{ number_format($invoice->refund_amount, 0, ',', '.') }}</b></div>
        @endif
    </div>
    @include('prints.partials.qz-tray-script')
</body>

</html>
