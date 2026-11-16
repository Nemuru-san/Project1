@php
    $autoPrint = $autoPrint ?? false;

    $company = \App\Support\CompanyProfile::get();
    $customer = $order->customer;
    $address = $order->customerAddress ?? $customer?->primaryAddress;
    $addressLines = collect([
        $address?->address,
        collect([$address?->district, $address?->city])->filter()->implode(', '),
        collect([$address?->province, $address?->postal_code])->filter()->implode(' '),
    ])->map(fn ($line) => trim((string) $line))->filter()->values();

    $reference = $order->preOrder?->pre_order_no ?? $order->salesCanvas?->canvas_no ?? '-';
    $netTotal = max(0, $order->grand_total - $order->dp_amount);
    // Baris kosong agar tinggi form tetap sama saat item sedikit (mengikuti form continuous).
    $minRows = 8;
    $fillerRows = max(0, $minRows - $order->items->count());
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sales Order {{ $order->order_no }}</title>
    @include('prints.partials.nota-style')
</head>
<body>
<div class="toolbar">
    <button class="primary" onclick="printWithQZTray()">Cetak Sales Order (QZ Tray)</button>
    <button class="secondary" onclick="window.print()">Cetak via Browser</button>
    <button onclick="window.close()">Tutup</button>
</div>

<div class="sheet">
    <div class="tearline">@for($i = 0; $i < 22; $i++)<span></span>@endfor</div>

    <div class="head">
        <div class="company">
            <div class="nm">{{ $company['name'] }}</div>
            @if($company['address'])<div>{{ $company['address'] }}</div>@endif
            @if($company['city'])<div>{{ $company['city'] }}</div>@endif
            @if($company['phone'])<div>Telp. {{ $company['phone'] }}</div>@endif
            @if($company['tax_number'])<div>NPWP {{ $company['tax_number'] }}</div>@endif
        </div>
        <div class="to">
            <div>{{ strtoupper($company['city'] ?: '-') }}, {{ $order->date->format('d-m-y') }}</div>
            <div class="nm">{{ $customer?->name ?? '-' }}</div>
            @foreach($addressLines as $line)<div>{{ $line }}</div>@endforeach
            @if($customer?->phone)<div>{{ $customer->phone }}</div>@endif
        </div>
    </div>

    <div class="title">
        <h1>SALES ORDER</h1>
        <div class="nota">No : {{ $order->order_no }}</div>
    </div>

    <div class="meta">
        <div class="cell">NO REF : <span class="u">{{ $reference }}</span></div>
        <div class="cell">SALES : {{ $order->salesman?->code ?? $order->salesman?->name ?? '-' }}</div>
        <div class="cell">Status {{ strtoupper(\App\Models\SalesOrder::STATUS_LABELS[$order->status] ?? $order->status) }}</div>
        <div class="cell">Hal 1 / 1</div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:26px">NO</th>
                <th class="l">N A M A &nbsp; B A R A N G</th>
                <th style="width:90px">BANYAKNYA</th>
                <th style="width:90px">HARGA</th>
                <th style="width:88px">D I S C O U N T</th>
                <th style="width:110px">JUMLAH</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $index => $item)
                <tr>
                    <td class="c">{{ $index + 1 }}.</td>
                    <td>{{ strtoupper($item->product?->name ?? '-') }}</td>
                    <td class="r">{{ number_format($item->qty, 0, ',', '.') }} {{ strtoupper($item->unit?->name ?? '') }}</td>
                    <td class="r">{{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="r">{{ number_format($item->discount_amount, 0, ',', '.') }}</td>
                    <td class="r">{{ number_format($item->line_total, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            @for($i = 0; $i < $fillerRows; $i++)
                <tr class="filler"><td colspan="6">&nbsp;</td></tr>
            @endfor
            <tr class="sep"><td colspan="6"></td></tr>
        </tbody>
    </table>

    <div class="lower">
        <div class="left">
            @if($order->notes)<div>Catatan : {{ $order->notes }}</div>@endif
            <div class="signs">
                <div>Hormat kami,<div class="line"></div></div>
                <div>Pemesan,<div class="line"></div></div>
            </div>
        </div>

        <div class="totals">
            <div><span>SUB TOTAL</span><span>{{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
            <div><span>DISCOUNT</span><span>{{ number_format($order->discount_total, 0, ',', '.') }}</span></div>
            @if($order->tax_amount > 0)
                <div><span>PPN</span><span>{{ number_format($order->tax_amount, 0, ',', '.') }}</span></div>
            @endif
            @if($order->dp_amount > 0)
                <div><span>PANJAR</span><span>{{ number_format($order->dp_amount, 0, ',', '.') }}</span></div>
            @endif
            <div class="grand"><span>TOTAL</span><span>{{ number_format($netTotal, 0, ',', '.') }}</span></div>
        </div>
    </div>

    <div class="foot">
        <div>ID : {{ strtoupper($order->creator?->name ?? '-') }} &nbsp;|&nbsp; {{ $order->order_no }}</div>
        <div>Prt. {{ now()->format('d-M-Y H:i') }}</div>
    </div>

    @if($order->status === \App\Models\SalesOrder::STATUS_DRAFT)
        <div class="status-draft">** DRAF - BELUM DIKONFIRMASI **</div>
    @elseif($order->status === \App\Models\SalesOrder::STATUS_CANCELLED)
        <div class="status-draft">** DIBATALKAN **</div>
    @endif

    <div class="tearline" style="padding-top:8px">@for($i = 0; $i < 22; $i++)<span></span>@endfor</div>
</div>

@if($autoPrint)
    <script>window.addEventListener('load', () => window.print());</script>
@endif
    @include('prints.partials.qz-tray-script')
</body>
</html>
