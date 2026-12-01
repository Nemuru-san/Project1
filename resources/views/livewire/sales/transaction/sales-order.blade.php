<div x-data="{ toastMsg: '', toastType: '' }"
    @toast.window="toastMsg = $event.detail.message; toastType = $event.detail.type; setTimeout(() => toastMsg = '', 3500)">
    <div x-cloak x-show="toastMsg" x-transition :class="toastType === 'success' ? 'bg-green-600' : 'bg-red-600'"
        class="fixed right-5 top-5 z-[80] rounded-lg px-4 py-2 text-sm text-white shadow-lg"><span
            x-text="toastMsg"></span>
    </div>

    <section class="my-4 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex flex-col gap-4 border-b border-gray-100 px-4 py-4 sm:px-5 lg:flex-row lg:items-center lg:justify-between dark:border-zinc-700"><div><h2 class="text-base font-semibold text-gray-900 dark:text-white">Filter Pesanan Penjualan</h2><p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Temukan pesanan penjualan berdasarkan kata kunci, status, atau rentang tanggal.</p></div><div class="flex flex-col gap-2 sm:flex-row sm:items-center"><x-report-buttons route="sales.transaction.salesOrder.report" :params="['search' => $search, 'status' => $statusFilter, 'date_from' => $dateFrom, 'date_to' => $dateTo]" /><button wire:click="openCreate" type="button" class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-blue-700 sm:w-auto"><svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" /></svg>Tambah Pesanan Penjualan</button></div></div>
            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:px-5 xl:grid-cols-[minmax(18rem,1fr)_auto_auto_auto] xl:items-end">
                <div class="sm:col-span-2 xl:col-span-1"><label for="goods-receive-search" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">Pencarian</label><div class="relative"><svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" /></svg><input id="goods-receive-search" wire:model.live.debounce.300ms="search" type="search" placeholder="Cari nomor SO, customer, atau salesman..." class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 pl-10 text-sm text-gray-900 placeholder:text-gray-400 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-zinc-800 dark:text-white"></div></div>
                <fieldset class="sm:col-span-2 xl:col-span-1"><legend class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">Rentang tanggal</legend><div class="flex items-center gap-2"><input wire:model.live="dateFrom" type="date" aria-label="Tanggal mulai" class="min-w-0 w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-zinc-800 dark:text-white"><span class="shrink-0 text-sm text-gray-400">s.d.</span><input wire:model.live="dateTo" type="date" aria-label="Tanggal akhir" class="min-w-0 w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-zinc-800 dark:text-white"></div></fieldset>
                <div class="flex items-end gap-2"><div class="min-w-0 flex-1 xl:w-32 xl:flex-none"><label for="goods-receive-per-page" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200">Tampilkan</label><select id="goods-receive-per-page" wire:model.live="perPage" class="block w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-zinc-800 dark:text-white"><option value="10">10 / hal</option><option value="25">25 / hal</option><option value="50">50 / hal</option></select></div>@if ($search || $dateFrom || $dateTo)<button wire:click="resetFilters" type="button" title="Reset filter" aria-label="Reset filter" class="mb-0.5 inline-flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-gray-300 text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-800 dark:border-zinc-600 dark:text-gray-300 dark:hover:bg-zinc-800 dark:hover:text-white"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.001 8.001 0 01-15.357-2M15 20h4" /></svg></button>@endif</div>
                <label class="flex cursor-pointer items-center gap-2 self-end rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-700 dark:border-gray-600 dark:bg-zinc-800 dark:text-gray-300 xl:col-start-4"><input type="checkbox" wire:model.live="showTrashed" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-zinc-800"> Tampilkan Terhapus</label>
            </div>
        </section>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
            <thead class="bg-gray-50 text-xs uppercase text-gray-700 dark:bg-zinc-800 dark:text-gray-200">
                <tr>
                    <th class="px-4 py-3">Nomor SO</th>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Referensi</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3 text-right">DP</th>
                    <th class="px-4 py-3 text-right">Sisa Tagihan</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                @forelse ($salesOrders as $order)
                    <tr wire:key="sales-order-{{ $order->id }}"
                        class="hover:bg-gray-50 dark:hover:bg-zinc-800 {{ $order->trashed() ? 'opacity-60' : '' }}">
                        <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900 dark:text-white">
                            {{ $order->order_no }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $order->date->format('d/m/Y') }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($order->order_type === 'direct')
                                Penjualan Langsung / Scan
                            @elseif ($order->pre_order_id)
                                <span
                                    class="rounded-full bg-purple-100 px-2 py-0.5 text-xs font-medium text-purple-800 dark:bg-purple-900 dark:text-purple-200">Pre
                                    Order</span>
                                <span class="ml-1 font-mono text-xs">{{ $order->preOrder?->pre_order_no ?? '-' }}</span>
                            @elseif ($order->sales_canvas_id)
                                <span
                                    class="rounded-full bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-800 dark:bg-sky-900 dark:text-sky-200">Kanvas</span>
                                <span class="ml-1 font-mono text-xs">{{ $order->salesCanvas?->canvas_no ?? '-' }}</span>
                            @else
                                Manual
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $order->customer?->name ?? '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-medium">Rp
                            {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right text-green-600">Rp
                            {{ number_format($order->dp_amount, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-medium">Rp
                            {{ number_format($order->amount_due, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <x-sales-status-badge :model="$order" />
                        </td>
                        <td class="px-4 py-3">
                            <div class="inline-block" x-data="{ open: false, top: 0, left: 0, toggle(el) { const r = el.getBoundingClientRect();
                                    this.top = r.bottom + 6;
                                    this.left = Math.max(8, r.right - 192);
                                    this.open = !this.open } }">
                                <button @click="toggle($el)" @click.outside="open=false" type="button"
                                    class="cursor-pointer p-0.5 text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white"><svg
                                        class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z" />
                                    </svg></button>
                                <div x-cloak x-show="open" :style="`position:fixed;top:${top}px;left:${left}px`"
                                    class="z-50 w-48 divide-y divide-gray-100 rounded bg-white shadow dark:divide-gray-600 dark:bg-gray-700">
                                    @if ($order->trashed())
                                        <button wire:click="restore({{ $order->id }})" @click="open=false"
                                            @disabled(!auth()->user()?->isSuperAdmin())
                                            class="flex w-full cursor-pointer items-center gap-2 px-4 py-2 text-sm text-green-600 hover:bg-green-600 hover:text-white disabled:cursor-not-allowed disabled:opacity-40">Pulihkan</button>
                                    @else
                                        <ul class="whitespace-nowrap py-1 text-sm dark:text-gray-200">
                                            <li><button wire:click="openDetail({{ $order->id }})"
                                                    @click="open=false"
                                                    class="flex w-full cursor-pointer items-center gap-2 px-4 py-2 hover:bg-gray-100 dark:hover:bg-gray-600"><svg
                                                        class="h-5 w-5" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                    </svg>Rincian</button></li>
                                            @if($order->order_type === 'direct' && $order->status === 'shipped' && $order->salesInvoice)
                                                <li><a href="{{ route('sales.transaction.salesOrder.thermal-print', $order->id) }}" target="_blank" @click="open=false"
                                                    class="flex w-full cursor-pointer items-center gap-2 px-4 py-2 text-purple-600 hover:bg-purple-600 hover:text-white dark:text-purple-300">
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2m-12-4h12v8H6v-8Z" />
                                                    </svg>Cetak Struk
                                                </a></li>
                                            @elseif($order->order_type !== 'direct')
                                                <li><a href="{{ route('sales.transaction.salesOrder.print', $order->id) }}" target="_blank" @click="open=false"
                                                    class="flex w-full cursor-pointer items-center gap-2 px-4 py-2 text-purple-600 hover:bg-purple-600 hover:text-white dark:text-purple-300">
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2m-12-4h12v8H6v-8Z" />
                                                    </svg>Cetak SO
                                                </a></li>
                                            @endif
                                            @if ($order->status === 'draft' && $order->order_type !== 'direct' && auth()->user()?->canPerform('sales.transaction.salesOrder', 'verify'))
                                                <li><button type="button"
                                                        wire:click="openConfirmOrder({{ $order->id }})"
                                                        @click="open=false"
                                                        class="flex w-full cursor-pointer items-center gap-2 px-4 py-2 text-green-600 hover:bg-green-600 hover:text-white dark:text-green-400"><svg
                                                            class="h-5 w-5" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                        </svg>Konfirmasi</button></li>
                                            @endif
                                            @if ($order->status === 'draft' && $order->order_type === 'direct' && auth()->user()?->canPerform('sales.transaction.salesOrder', 'verify'))
                                                <li><button type="button"
                                                        wire:click="openCheckout({{ $order->id }})"
                                                        @click="open=false"
                                                        class="flex w-full cursor-pointer items-center gap-2 px-4 py-2 text-emerald-600 hover:bg-emerald-600 hover:text-white dark:text-emerald-400"><svg
                                                            class="h-5 w-5" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                                                        </svg>Checkout & Proses</button></li>
                                            @endif
                                            @if (in_array($order->status, ['draft', 'confirmed'], true) && auth()->user()?->canCancelTransactions())
                                                <li><button type="button"
                                                        wire:click="confirmCancelOrder({{ $order->id }})"
                                                        @click="open=false"
                                                        class="flex w-full cursor-pointer items-center gap-2 px-4 py-2 text-red-600 hover:bg-red-600 hover:text-white dark:text-red-300"><svg
                                                            class="h-5 w-5" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>Batalkan SO</button></li>
                                            @endif
                                            @php $locked = ! $order->isEditable(); @endphp
                                            <li><button @if (!$locked) wire:click="openEdit({{ $order->id }})" @endif
                                                    @disabled($locked) @click="open=false"
                                                    title="{{ $locked ? $order->editLockReason() : '' }}"
                                                    class="flex w-full items-center gap-2 px-4 py-2 {{ $locked ? 'cursor-not-allowed opacity-40 text-gray-400 dark:text-gray-500' : 'cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-600' }}"><svg
                                                        class="h-5 w-5" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>Ubah</button></li>
                                        </ul>
                                        <div class="py-1"><button @if (!$locked) wire:click="confirmDelete({{ $order->id }})" @endif
                                                @click="open=false" @disabled($locked || !auth()->user()?->isSuperAdmin())
                                                title="{{ $locked ? $order->editLockReason() : '' }}"
                                                class="flex w-full cursor-pointer items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-600 hover:text-white disabled:cursor-not-allowed disabled:opacity-40"><svg
                                                    class="h-5 w-5" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>Hapus</button></div>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-10 text-center text-gray-400">Belum ada Sales Order.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $salesOrders->links() }}</div>

    @if ($showModal)
        <div
            class="fixed inset-0 z-40 flex items-start justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-sm">
            <div
                class="mx-auto flex h-[80vh] max-h-[calc(100dvh-2rem)] w-full max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-xl dark:bg-zinc-800">
                <div
                    class="flex shrink-0 items-center justify-between border-b border-gray-200 bg-zinc-50 px-8 py-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-lg font-semibold dark:text-white">
                        {{ $editingId ? 'Ubah Sales Order' : 'Tambah Sales Order' }}</h3>
                    <button wire:click="$set('showModal', false)" type="button"
                        class="cursor-pointer text-gray-400 hover:text-white"><svg class="h-5 w-5" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg></button>
                </div>

                <form wire:submit="save" x-on:scan-focus.window="$nextTick(() => $refs.scanInput?.focus())"
                    x-on:scroll-to-error.window="setTimeout(() => $el.querySelector('p.text-red-500')?.scrollIntoView({ block: 'center', behavior: 'smooth' }), 50)"
                    x-on:keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()"
                    class="flex min-h-0 flex-1 flex-col">
                    <div class="min-h-0 flex-1 touch-pan-y overflow-y-auto px-8 py-6"
                        style="overscroll-behavior: contain; scrollbar-gutter: stable; -webkit-overflow-scrolling: touch;">
                        <div class="grid gap-5 sm:grid-cols-2 sm:gap-x-12 sm:gap-y-6">
                            <div><label class="mb-3 block text-base font-medium text-gray-900 dark:text-white">Nomor
                                    SO</label><input wire:model="orderNo" readonly
                                    class="block w-full cursor-not-allowed rounded-lg border border-gray-300 bg-gray-100 p-2.5 text-sm text-gray-900 dark:border-gray-600 dark:bg-zinc-700 dark:text-gray-400">
                            </div>
                            <div><label
                                    class="mb-3 block text-base font-medium text-gray-900 dark:text-white">Tanggal</label><input
                                    wire:model="date" type="date"
                                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                @error('date')
                                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                            <div><label class="mb-3 block text-base font-medium text-gray-900 dark:text-white">Mode Transaksi</label><select wire:model.live="orderType"
                                    @disabled($editingId)
                                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                    <option value="regular">Sales Order Reguler</option>
                                    <option value="direct">Penjualan Langsung / Scan</option>
                                </select>
                                @error('orderType')
                                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                            @if($orderType === 'regular')
                            <div><label class="mb-3 block text-base font-medium text-gray-900 dark:text-white">Sumber Sales Order</label><select wire:model.live="sourceType"
                                    @disabled($editingId)
                                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                    <option value="manual">Manual / Tanpa Referensi</option>
                                    <option value="sales_canvas">Sales Kanvas</option>
                                    <option value="pre_order">Pre Order</option>
                                </select>
                                @error('sourceType')
                                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                            @endif
                            @if ($sourceType === 'sales_canvas')
                                <div><label
                                        class="mb-3 block text-base font-medium text-gray-900 dark:text-white">Nomor
                                        Sales Kanvas</label><select wire:model.live="salesCanvasId"
                                        @disabled($editingId)
                                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                        <option value="">-- Pilih Sales Kanvas --</option>
                                        @foreach ($salesCanvases as $salesCanvas)
                                            <option value="{{ $salesCanvas->id }}">{{ $salesCanvas->canvas_no }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('salesCanvasId')
                                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            @elseif($sourceType === 'pre_order')
                                <div><label
                                        class="mb-3 block text-base font-medium text-gray-900 dark:text-white">Nomor
                                        Pre Order</label><select wire:model.live="preOrderId"
                                        @disabled($editingId)
                                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                        <option value="">-- Pilih Pre Order --</option>
                                        @foreach ($preOrders as $preOrder)
                                            <option value="{{ $preOrder->id }}">{{ $preOrder->pre_order_no }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('preOrderId')
                                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif
                            <div><label
                                    class="mb-3 block text-base font-medium text-gray-900 dark:text-white">Customer</label><select
                                    wire:model.live="customerId"
                                    @disabled($sourceType === 'pre_order' && $preOrderId)
                                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-70 dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                    <option value="">-- Pilih Customer --</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}">{{ $customer->code }} -
                                            {{ $customer->name }}</option>
                                    @endforeach
                                </select>
                                @if ($sourceType === 'pre_order' && $preOrderId)
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Customer dan alamat pengiriman mengikuti Pre Order dan tidak dapat diubah.</p>
                                @endif
                                @error('customerId')
                                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                                @enderror
                                @if ($creditSummary)
                                    <x-credit-summary :summary="$creditSummary" class="mt-3" />
                                @endif
                            </div>
                            <div>
                                <label class="mb-3 block text-base font-medium text-gray-900 dark:text-white">Pajak
                                    (PPN 11%)</label>
                                <label class="inline-flex cursor-pointer items-center"><span
                                        class="text-base text-gray-600 dark:text-gray-400">Tidak</span><span
                                        class="relative mx-3"><input wire:model.live="tax" type="checkbox"
                                            class="peer sr-only"><span
                                            class="block h-5 w-9 rounded-full bg-red-200 after:absolute after:start-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-red-500 after:transition-all after:content-[''] peer-checked:bg-primary-600 peer-checked:after:translate-x-full"></span></span><span
                                        class="text-base text-gray-600 dark:text-gray-400">Ya</span></label>
                            </div>
                            <div class="sm:col-span-2"><label
                                    class="mb-3 block text-base font-medium text-gray-900 dark:text-white">Alamat
                                    Pengiriman</label><select wire:model="customerAddressId"
                                    @disabled(!$customerId || ($sourceType === 'pre_order' && $preOrderId))
                                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                    <option value="">Tanpa alamat pengiriman</option>
                                    @foreach ($customerAddresses as $address)
                                        <option value="{{ $address->id }}">{{ $address->code }} -
                                            {{ $address->address }}</option>
                                    @endforeach
                                </select>
                                @error('customerAddressId')
                                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-6"><label
                                class="mb-3 block text-base font-medium text-gray-900 dark:text-white">Catatan</label>
                            <textarea wire:model="notes" rows="3"
                                class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-primary-600 focus:ring-primary-600 dark:border-gray-600 dark:bg-zinc-800 dark:text-white"
                                placeholder="Masukkan catatan atau keterangan tambahan..."></textarea>
                            @error('notes')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        @if($orderType === 'direct')
                            <div class="mt-6 rounded-xl border-2 border-blue-300 bg-blue-50 p-5 dark:border-blue-800 dark:bg-blue-950/30">
                                <div class="mb-4">
                                    <h3 class="text-lg font-bold text-blue-900 dark:text-blue-200">Scan Barang</h3>
                                    <p class="text-sm text-blue-700 dark:text-blue-300">Pilih gudang, lalu scan barcode atau SKU. Scan produk yang sama akan menambah qty.</p>
                                </div>
                                <div class="grid gap-4 md:grid-cols-[260px_1fr_auto]">
                                    <div>
                                        <label class="mb-1 block text-sm font-medium dark:text-white">Gudang</label>
                                        <select wire:model="scanWarehouseId" class="w-full rounded-lg border border-gray-300 bg-white p-3 text-sm dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                            <option value="">-- Pilih Gudang --</option>
                                            @foreach($warehouses as $warehouse)
                                                <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('scanWarehouseId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-sm font-medium dark:text-white">Barcode / SKU</label>
                                        <input x-ref="scanInput" wire:model="scanCode" wire:keydown.enter.prevent="scanProduct"
                                            type="text" autocomplete="off" autofocus placeholder="Scan barcode lalu tekan Enter"
                                            class="w-full rounded-lg border border-blue-400 bg-white p-3 font-mono text-lg dark:border-blue-700 dark:bg-zinc-800 dark:text-white">
                                        @error('scanCode') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                    <button type="button" wire:click="scanProduct" class="self-end rounded-lg bg-blue-600 px-6 py-3 font-medium text-white hover:bg-blue-700">Tambah</button>
                                </div>
                            </div>
                        @endif
                        <div class="mt-12">
                            <h3 class="mb-4 text-lg font-bold text-gray-900 dark:text-white">Detail Produk</h3>
                            @error('items')
                                <p class="mb-2 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                            <div class="overflow-x-auto">
                                <table
                                    class="w-full min-w-max border-collapse border border-gray-300 text-left text-sm dark:border-zinc-600 dark:text-white">
                                    <thead class="bg-gray-200 text-xs font-bold uppercase dark:bg-zinc-700">
                                        <tr>
                                            <th
                                                class="w-14 border border-gray-300 px-4 py-3 text-center dark:border-zinc-600">
                                                <button wire:click="openProductPicker" type="button"
                                                    class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-sm bg-blue-600 text-xl text-white hover:bg-blue-700">+</button>
                                            </th>
                                            <th class="border border-gray-300 px-4 py-3 dark:border-zinc-600">No.</th>
                                            <th class="border border-gray-300 px-4 py-3 dark:border-zinc-600">Kode</th>
                                            <th class="border border-gray-300 px-4 py-3 dark:border-zinc-600">Produk
                                            </th>
                                            <th class="border border-gray-300 px-4 py-3 dark:border-zinc-600">Gudang
                                            </th>
                                            <th class="border border-gray-300 px-4 py-3 dark:border-zinc-600">Satuan
                                            </th>
                                            <th class="border border-gray-300 px-4 py-3 dark:border-zinc-600">AFS (Stok Tersedia)</th>
                                            <th class="border border-gray-300 px-4 py-3 dark:border-zinc-600">Qty</th>
                                            <th class="border border-gray-300 px-4 py-3 dark:border-zinc-600">Harga
                                            </th>
                                            <th class="border border-gray-300 px-4 py-3 dark:border-zinc-600">Diskon
                                            </th>
                                            <th class="border border-gray-300 px-4 py-3 dark:border-zinc-600">Subtotal
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($items as $index => $item)
                                            <tr wire:key="so-item-{{ $item['product_id'] }}-{{ $item['warehouse_id'] }}-{{ $index }}"
                                                class="hover:bg-gray-100 dark:hover:bg-zinc-800">
                                                <td
                                                    class="border border-gray-300 px-4 py-3 text-center dark:border-zinc-600">
                                                    <button wire:click="removeItem({{ $index }})"
                                                        type="button" class="cursor-pointer text-red-500"><svg
                                                            class="h-4 w-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg></button></td>
                                                <td class="border border-gray-300 px-4 py-3 dark:border-zinc-600">
                                                    {{ $index + 1 }}</td>
                                                <td class="border border-gray-300 px-4 py-3 dark:border-zinc-600">
                                                    {{ $item['sku'] }}</td>
                                                <td class="border border-gray-300 px-4 py-3 dark:border-zinc-600">
                                                    {{ $item['name'] }}</td>
                                                <td class="border border-gray-300 px-4 py-3 dark:border-zinc-600">
                                                    <select wire:model.live="items.{{ $index }}.warehouse_id"
                                                        class="w-48 rounded-lg border border-gray-300 bg-gray-50 p-2 text-xs dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                                        <option value="">Pilih gudang</option>
                                                        @foreach ($warehouses as $warehouse)
                                                            <option value="{{ $warehouse->id }}">
                                                                {{ $warehouse->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td class="border border-gray-300 px-4 py-3 dark:border-zinc-600">
                                                    <select wire:model.live="items.{{ $index }}.unit_id"
                                                        class="w-36 rounded-lg border border-gray-300 bg-gray-50 p-2 text-xs dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                                        @foreach ($item['unit_options'] as $unit)
                                                            <option value="{{ $unit['unit_id'] }}">
                                                                {{ $unit['unit_name'] }} (x{{ $unit['conversion'] }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td class="border border-gray-300 px-4 py-3 dark:border-zinc-600"><span
                                                        class="rounded bg-blue-100 px-2.5 py-1 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">{{ $item['stock_available_display'] ?? number_format($item['stock_available'], 0, ',', '.') . ' ' . $item['base_unit_name'] }}</span>
                                                </td>
                                                @foreach (['qty' => 'w-24', 'unit_price' => 'w-28', 'discount_amount' => 'w-28'] as $field => $width)
                                                    <td class="border border-gray-300 px-4 py-3 dark:border-zinc-600">
                                                        <input type="text" inputmode="numeric" autocomplete="off"
                                                            x-data="{ display: '{{ number_format($item[$field] ?? 0, 0, ',', '.') }}' }" x-model="display"
                                                            x-effect="display = Number($wire.items[{{ $index }}]?.{{ $field }} ?? 0).toLocaleString('id-ID')"
                                                            @input="let raw=display.replace(/\./g,'').replace(/\D/g,''); display=raw===''?'':Number(raw).toLocaleString('id-ID'); $wire.set('items.{{ $index }}.{{ $field }}',raw===''?0:Number(raw));"
                                                            class="{{ $width }} rounded-lg border border-gray-300 bg-gray-50 p-2 text-xs dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                                        @error("items.$index.$field")
                                                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                                                        @enderror
                                                    </td>
                                                @endforeach
                                                <td
                                                    class="border border-gray-300 px-4 py-3 text-right font-medium dark:border-zinc-600">
                                                    Rp
                                                    {{ number_format(max(0, (int) $item['qty'] * (int) $item['unit_price'] - (int) $item['discount_amount']), 0, ',', '.') }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="11"
                                                    class="border border-gray-300 px-4 py-8 text-center text-gray-400 dark:border-zinc-600">
                                                    Belum ada produk. Klik tombol <strong>+</strong> untuk menambahkan.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="mt-6 rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                            <h4 class="mb-4 font-bold dark:text-white">Detail Harga</h4>
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                @foreach (['Bruto' => 'subtotal', 'Total Diskon' => 'discount', 'PPN (11%)' => 'tax', 'Neto' => 'grand_total'] as $label => $key)
                                    <div><label
                                            class="mb-2 block text-sm font-medium dark:text-white">{{ $label }}</label><input
                                            value="Rp {{ number_format($totals[$key], 0, ',', '.') }}" disabled
                                            class="block w-full cursor-not-allowed rounded-lg border border-gray-300 bg-gray-100 p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-700 dark:text-gray-400">
                                    </div>
                                @endforeach
                            </div>
                            @if ($sourceType === 'pre_order' && $preOrderId)
                                {{-- DP terposting dari Pesanan Awal mengurangi tagihan SO. --}}
                                @php $formDp = min($dpAmount, $totals['grand_total']); @endphp
                                <div class="mt-4 grid gap-4 border-t border-gray-200 pt-4 sm:grid-cols-2 lg:grid-cols-4 dark:border-gray-700">
                                    <div class="lg:col-start-3"><label
                                            class="mb-2 block text-sm font-medium text-green-700 dark:text-green-400">DP dari Pre Order</label><input
                                            value="- Rp {{ number_format($formDp, 0, ',', '.') }}" disabled
                                            class="block w-full cursor-not-allowed rounded-lg border border-green-300 bg-green-50 p-2.5 text-sm text-green-700 dark:border-green-800 dark:bg-green-950/30 dark:text-green-300">
                                    </div>
                                    <div><label class="mb-2 block text-sm font-medium dark:text-white">Sisa
                                            Tagihan</label><input
                                            value="Rp {{ number_format(max(0, $totals['grand_total'] - $formDp), 0, ',', '.') }}"
                                            disabled
                                            class="block w-full cursor-not-allowed rounded-lg border border-gray-300 bg-gray-100 p-2.5 text-sm font-semibold dark:border-gray-600 dark:bg-zinc-700 dark:text-gray-200">
                                    </div>
                                </div>
                            @endif
                        </div>
                        @if($orderType === 'direct')
                            @php $selectedCustomer = $customers->firstWhere('id', $customerId); @endphp
                            <div class="mt-6 rounded-xl border border-emerald-300 bg-emerald-50 p-5 dark:border-emerald-800 dark:bg-emerald-950/30">
                                <h4 class="mb-4 text-lg font-bold text-emerald-900 dark:text-emerald-200">Pembayaran & Checkout</h4>
                                @error('checkout') <p class="mb-3 rounded bg-red-100 p-2 text-sm text-red-700">{{ $message }}</p> @enderror
                                @if($selectedCustomer)
                                    <div class="mb-4 grid gap-2 rounded-lg bg-white/70 p-3 text-sm md:grid-cols-2 lg:grid-cols-5 dark:bg-zinc-900/50 dark:text-gray-200">
                                        <div>Customer: <strong>{{ $selectedCustomer->name }}</strong></div>
                                        <div>Plafon: <strong>{{ $selectedCustomer->credit_limit === null ? 'Tanpa batas' : 'Rp '.number_format($selectedCustomer->credit_limit, 0, ',', '.') }}</strong></div>
                                        <div>Piutang Berjalan: <strong>Rp {{ number_format($creditSummary['outstanding'] ?? 0, 0, ',', '.') }}</strong></div>
                                        <div>Sisa Plafon: <strong class="{{ ($creditSummary['remaining'] ?? 0) < 0 ? 'text-red-600' : '' }}">{{ ($creditSummary['remaining'] ?? null) === null ? 'Tanpa batas' : 'Rp '.number_format($creditSummary['remaining'], 0, ',', '.') }}</strong></div>
                                        <div>Termin: <strong>{{ $selectedCustomer->payment_terms_days }} hari</strong></div>
                                    </div>
                                @endif
                                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                                    <div>
                                        <label class="mb-1 block text-sm font-medium dark:text-white">Jenis Pembayaran</label>
                                        <select wire:model.live="paymentMode" class="w-full rounded-lg border p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                            <option value="paid">Lunas</option>
                                            <option value="partial">Bayar Sebagian</option>
                                            <option value="credit">Kredit</option>
                                        </select>
                                    </div>
                                    @if($paymentMode !== 'credit')
                                        <div>
                                            <label class="mb-1 block text-sm font-medium dark:text-white">Metode</label>
                                            <select wire:model="paymentMethod" class="w-full rounded-lg border p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                                <option value="Tunai">Tunai</option>
                                                <option value="Transfer">Transfer</option>
                                                <option value="Giro">Giro</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-sm font-medium dark:text-white">Akun Kas / Bank</label>
                                            <select wire:model="bankAccountId" class="w-full rounded-lg border p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                                <option value="">-- Pilih Akun --</option>
                                                @foreach($bankAccounts as $account)
                                                    <option value="{{ $account->id }}">{{ $account->display_label }}</option>
                                                @endforeach
                                            </select>
                                            @error('bankAccountId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                        </div>
                                    @endif
                                    <div>
                                        <label class="mb-1 block text-sm font-medium dark:text-white">Jumlah Dibayar</label>
                                        @if($paymentMode === 'partial')
                                            <input wire:model="paidAmount" type="number" min="1" max="{{ max(0, $totals['grand_total'] - 1) }}" class="w-full rounded-lg border p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                        @else
                                            <input value="Rp {{ number_format($paymentMode === 'paid' ? $totals['grand_total'] : 0, 0, ',', '.') }}" readonly class="w-full rounded-lg border bg-gray-100 p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-700 dark:text-gray-300">
                                        @endif
                                        @error('paidAmount') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                                <div class="mt-4 flex justify-between rounded-lg border-t border-emerald-300 pt-4 text-sm dark:border-emerald-800 dark:text-gray-200">
                                    <span>Sisa setelah checkout</span>
                                    <strong>Rp {{ number_format(max(0, $totals['grand_total'] - ($paymentMode === 'paid' ? $totals['grand_total'] : ($paymentMode === 'credit' ? 0 : $paidAmount))), 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div
                        class="flex shrink-0 justify-end gap-2 border-t border-gray-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <button wire:click="$set('showModal', false)" type="button"
                            class="cursor-pointer rounded-lg border border-gray-600 px-4 py-2 text-sm dark:text-gray-300">Batal</button>
                        @if($orderType === 'direct' && auth()->user()?->canPerform('sales.transaction.salesOrder', 'verify'))
                            <button type="button" wire:click="checkout" wire:loading.attr="disabled" wire:target="checkout"
                                class="cursor-pointer rounded-lg bg-emerald-600 px-5 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50">
                                <span wire:loading.remove wire:target="checkout">Checkout & Proses</span>
                                <span wire:loading wire:target="checkout">Memproses...</span>
                            </button>
                        @endif
                        <button
                            type="submit" wire:loading.attr="disabled"
                            class="cursor-pointer rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700 disabled:opacity-50"><span
                                wire:loading.remove wire:target="save">Simpan</span><span wire:loading
                                wire:target="save">Menyimpan...</span></button></div>
                </form>
            </div>
        </div>
    @endif

    @if ($showProductModal)
        <div
            class="fixed inset-0 z-[60] flex items-start justify-center overflow-hidden bg-black/50 p-4 backdrop-blur-sm">
            <div
                class="flex h-[80vh] max-h-[calc(100dvh-2rem)] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl dark:bg-zinc-900">
                <div class="flex items-center justify-between border-b px-6 py-4 dark:border-zinc-700">
                    <div>
                        <h3 class="text-lg font-semibold dark:text-white">Tambah Detail Produk</h3>
                        <p class="text-sm text-gray-500">Cari produk dan pilih dari daftar.</p>
                    </div><button wire:click="$set('showProductModal', false)"
                        class="cursor-pointer text-gray-400">&times;</button>
                </div>
                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-6">
                    <div class="grid gap-4 sm:grid-cols-[1fr_auto]"><input
                            wire:model.live.debounce.300ms="productSearch" placeholder="Cari produk (nama / kode)..."
                            class="rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-800 dark:text-white"><select
                            wire:model.live="categoryFilter"
                            class="rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="overflow-x-auto rounded-xl border border-gray-300 dark:border-zinc-600">
                        <table class="w-full text-left text-sm dark:text-white">
                            <thead class="bg-gray-100 text-xs uppercase dark:bg-zinc-800">
                                <tr>
                                    <th class="px-4 py-3 text-center">Pilih</th>
                                    <th class="px-4 py-3">Kode</th>
                                    <th class="px-4 py-3">Nama Produk</th>
                                    <th class="px-4 py-3">Kategori</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($products as $product)
                                    @php $added=collect($items)->contains('product_id',$product->id); @endphp
                                    <tr wire:key="sales-order-product-picker-{{ $product->id }}"
                                        @click="$event.currentTarget.querySelector('input[type=checkbox]:not(:disabled)')?.click()"
                                        class="border-t dark:border-zinc-700 {{ $added ? 'cursor-not-allowed opacity-50' : 'cursor-pointer hover:bg-gray-50 dark:hover:bg-zinc-800' }}">
                                        <td class="px-4 py-3 text-center"><input wire:model="selectedProductIds"
                                                type="checkbox" value="{{ $product->id }}" @click.stop
                                                @disabled($added)
                                                class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 dark:border-gray-600 dark:bg-zinc-800">
                                        </td>
                                        <td class="px-4 py-3">{{ $product->sku }}</td>
                                        <td class="px-4 py-3">{{ $product->name }}</td>
                                        <td class="px-4 py-3">{{ $product->category?->name ?? '-' }}</td>
                                </tr>@empty<tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-gray-400">Produk tidak
                                            ditemukan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="flex justify-end gap-2 border-t pt-4 dark:border-zinc-700"><button
                            wire:click="$set('showProductModal', false)"
                            class="rounded-lg border px-4 py-2 text-sm dark:text-white">Batal</button><button
                            wire:click="addSelectedProducts"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Tambah Produk Terpilih</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($showDeleteModal)
        <div class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm">
            <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl dark:bg-zinc-800">
                <h3 class="mb-2 text-lg font-semibold dark:text-white">Hapus Sales Order?</h3>
                <p class="mb-6 text-sm text-gray-400">Data akan dipindahkan ke tempat sampah.</p>
                <div class="flex justify-end gap-3"><button wire:click="$set('showDeleteModal', false)"
                        class="cursor-pointer rounded-lg border border-gray-600 px-4 py-2 text-sm dark:text-gray-300">Batal</button><button
                        wire:click="delete" @disabled(!auth()->user()?->isSuperAdmin())
                        class="cursor-pointer rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-40">Hapus</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showCancelOrderModal)
        <x-cancel-transaction-modal title="Batalkan Pesanan Penjualan?" confirm="cancelOrder" close="closeCancelOrder">
            Booking stok SO ini akan dilepas. Jika SO berasal dari Pre Order atau Sales Kanvas, sumbernya kembali
            bisa dipakai untuk SO baru (DP Pre Order tetap tersimpan). Pembatalan hanya bisa dilakukan selama SO
            belum memiliki Surat Jalan.
        </x-cancel-transaction-modal>
    @endif

    @if ($showDetailModal && $selectedOrder)
        <div
            class="fixed inset-0 z-50 flex items-start justify-center overflow-hidden bg-black/60 p-4 backdrop-blur-sm">
            <div
                class="flex max-h-[min(80vh,calc(100dvh-2rem))] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-zinc-900">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-zinc-700">
                    <div>
                        <h3 class="text-lg font-semibold dark:text-white">Detail Sales Order</h3>
                        <p class="mt-0.5 font-mono text-sm text-gray-400">{{ $selectedOrder->order_no }}</p>
                    </div>
                    <button wire:click="$set('showDetailModal', false)"
                        class="cursor-pointer text-gray-400 hover:text-white"><svg class="h-5 w-5" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg></button>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto p-6">
                    <dl class="grid grid-cols-2 gap-4 text-sm md:grid-cols-4">
                        <div>
                            <dt class="text-gray-400">Tanggal</dt>
                            <dd class="font-medium dark:text-white">{{ $selectedOrder->date->format('d/m/Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Referensi</dt>
                            <dd class="font-medium dark:text-white">
                                @if ($selectedOrder->pre_order_id)
                                    <span
                                        class="rounded-full bg-purple-100 px-2 py-0.5 text-xs font-medium text-purple-800 dark:bg-purple-900 dark:text-purple-200">Dari
                                        Pre Order</span>
                                    <span class="ml-1 font-mono">{{ $selectedOrder->preOrder?->pre_order_no ?? '-' }}</span>
                                @else
                                    {{ $selectedOrder->salesCanvas?->canvas_no ?? 'Manual' }}
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Customer</dt>
                            <dd class="font-medium dark:text-white">{{ $selectedOrder->customer?->name ?? '-' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 overflow-x-auto rounded-lg border border-gray-200 dark:border-zinc-700">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-zinc-800">
                                <tr>
                                    <th class="px-3 py-3 text-left">Produk</th>
                                    <th class="px-3 py-3 text-left">Gudang</th>
                                    <th class="px-3 py-3 text-left">Satuan</th>
                                    <th class="px-3 py-3 text-right">Qty</th>
                                    <th class="px-3 py-3 text-right">Harga</th>
                                    <th class="px-3 py-3 text-right">Diskon</th>
                                    <th class="px-3 py-3 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-zinc-700">
                                @foreach ($selectedOrder->items as $item)
                                    <tr>
                                        <td class="px-3 py-3 dark:text-white">{{ $item->product?->name ?? '-' }}</td>
                                        <td class="px-3 py-3">{{ $item->warehouse?->desc ?? '-' }}</td>
                                        <td class="px-3 py-3">{{ $item->unit?->name ?? '-' }}</td>
                                        <td class="px-3 py-3 text-right">{{ number_format($item->qty, 0, ',', '.') }}
                                        </td>
                                        <td class="px-3 py-3 text-right">Rp
                                            {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                        <td class="px-3 py-3 text-right">Rp
                                            {{ number_format($item->discount_amount, 0, ',', '.') }}</td>
                                        <td class="px-3 py-3 text-right">Rp
                                            {{ number_format($item->line_total, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="ml-auto mt-5 w-full max-w-sm space-y-2 text-sm">
                        <div class="flex justify-between"><span>Bruto</span><span>Rp
                                {{ number_format($selectedOrder->subtotal, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between"><span>Diskon</span><span>Rp
                                {{ number_format($selectedOrder->discount_total, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between"><span>PPN</span><span>Rp
                                {{ number_format($selectedOrder->tax_amount, 0, ',', '.') }}</span></div>
                        <div
                            class="flex justify-between border-t pt-2 text-base font-bold dark:border-zinc-700 dark:text-white">
                            <span>Neto</span><span>Rp
                                {{ number_format($selectedOrder->grand_total, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between text-green-600"><span>DP Terpakai</span><span>- Rp
                                {{ number_format($selectedOrder->dp_amount, 0, ',', '.') }}</span></div>
                        <div
                            class="flex justify-between border-t pt-2 text-base font-bold dark:border-zinc-700 dark:text-white">
                            <span>Sisa Tagihan</span><span>Rp
                                {{ number_format($selectedOrder->amount_due, 0, ',', '.') }}</span></div>
                    </div>
                </div>
                <div class="flex justify-end border-t border-gray-200 px-6 py-4 dark:border-zinc-700"><button
                        wire:click="$set('showDetailModal', false)"
                        class="cursor-pointer rounded-lg bg-zinc-700 px-5 py-2 text-sm font-medium text-white hover:bg-zinc-600">Tutup</button>
                </div>
            </div>
        </div>
    @endif
    @if ($showConfirmModal)
        <div class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 dark:bg-zinc-800">
                <div class="mb-4 flex items-center gap-3">
                    <div class="rounded-full bg-green-100 p-2 dark:bg-green-900/40"><svg
                            class="h-5 w-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg></div>
                    <h3 class="text-lg font-semibold dark:text-white">Konfirmasi Pesanan Penjualan?</h3>
                </div>
                <p class="mb-4 text-sm text-gray-400">Setelah dikonfirmasi, pesanan tidak dapat diubah dan dapat
                    digunakan untuk Surat Jalan serta Pembayaran Piutang.</p>
                @if ($confirmCreditSummary)
                    <x-credit-summary :summary="$confirmCreditSummary" class="mb-6" />
                @endif
                @foreach (['stock', 'credit_limit', 'status'] as $confirmErrorKey)
                    @error($confirmErrorKey)
                        <p class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-600 dark:bg-red-950/40 dark:text-red-300">
                            {{ $message }}</p>
                    @enderror
                @endforeach
                <div class="flex justify-end gap-3"><button wire:click="$set('showConfirmModal',false)"
                        class="rounded-lg border px-4 py-2">Batal</button><button wire:click="confirmOrder"
                        wire:loading.attr="disabled" wire:target="confirmOrder" type="button"
                        class="cursor-pointer rounded-lg bg-green-600 px-4 py-2 text-white hover:bg-green-700 disabled:opacity-50"><span
                            wire:loading.remove wire:target="confirmOrder">Ya, Konfirmasi</span><span wire:loading
                            wire:target="confirmOrder">Memproses...</span></button></div>
            </div>
        </div>
    @endif
    @if ($showCheckoutModal && $checkoutOrder)
        @php $checkoutTotal = (int) $checkoutOrder->grand_total; @endphp
        <div class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 dark:bg-zinc-800">
                <div class="mb-4 flex items-center gap-3">
                    <div class="rounded-full bg-emerald-100 p-2 dark:bg-emerald-900/40"><svg
                            class="h-5 w-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                        </svg></div>
                    <div>
                        <h3 class="text-lg font-semibold dark:text-white">Checkout Penjualan Langsung</h3>
                        <p class="text-xs text-gray-400">{{ $checkoutOrder->order_no }} &middot; {{ $checkoutOrder->customer?->name ?? '-' }}</p>
                    </div>
                </div>
                <p class="mb-4 text-sm text-gray-400">Stok akan dikurangi, Surat Jalan dan Faktur dibuat otomatis, lalu
                    pesanan ditutup. Proses ini tidak dapat dibatalkan.</p>
                @error('checkout') <p class="mb-3 rounded bg-red-100 p-2 text-sm text-red-700">{{ $message }}</p> @enderror

                <div class="mb-4 grid grid-cols-2 gap-2 rounded-lg bg-gray-50 p-3 text-sm dark:bg-zinc-900/60 dark:text-gray-200">
                    <div class="text-gray-500 dark:text-gray-400">Jumlah Item</div>
                    <div class="text-right font-medium">{{ $checkoutOrder->items->count() }} barang</div>
                    <div class="text-gray-500 dark:text-gray-400">Total Transaksi</div>
                    <div class="text-right font-semibold">Rp {{ number_format($checkoutTotal, 0, ',', '.') }}</div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium dark:text-white">Jenis Pembayaran</label>
                        <select wire:model.live="paymentMode" class="w-full rounded-lg border p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                            <option value="paid">Lunas</option>
                            <option value="partial">Bayar Sebagian</option>
                            <option value="credit">Kredit</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium dark:text-white">Jumlah Dibayar</label>
                        @if($paymentMode === 'partial')
                            <input wire:model.live.debounce.400ms="paidAmount" type="number" min="1" max="{{ max(0, $checkoutTotal - 1) }}" class="w-full rounded-lg border p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                        @else
                            <input value="Rp {{ number_format($paymentMode === 'paid' ? $checkoutTotal : 0, 0, ',', '.') }}" readonly class="w-full rounded-lg border bg-gray-100 p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-700 dark:text-gray-300">
                        @endif
                        @error('paidAmount') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>
                    @if($paymentMode !== 'credit')
                        <div>
                            <label class="mb-1 block text-sm font-medium dark:text-white">Metode</label>
                            <select wire:model="paymentMethod" class="w-full rounded-lg border p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                <option value="Tunai">Tunai</option>
                                <option value="Transfer">Transfer</option>
                                <option value="Giro">Giro</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium dark:text-white">Akun Kas / Bank</label>
                            <select wire:model="bankAccountId" class="w-full rounded-lg border p-2.5 text-sm dark:border-gray-600 dark:bg-zinc-800 dark:text-white">
                                <option value="">-- Pilih Akun --</option>
                                @foreach($bankAccounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->display_label }}</option>
                                @endforeach
                            </select>
                            @error('bankAccountId') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </div>

                <div class="mt-4 flex justify-between border-t border-gray-200 pt-3 text-sm dark:border-zinc-700 dark:text-gray-200">
                    <span>Sisa tagihan setelah checkout</span>
                    <strong>Rp {{ number_format($checkoutRemaining, 0, ',', '.') }}</strong>
                </div>
                @if ($checkoutCreditSummary && $checkoutRemaining > 0)
                    <x-credit-summary :summary="$checkoutCreditSummary" class="mt-3" />
                @endif

                <div class="mt-6 flex justify-end gap-3"><button wire:click="closeCheckout" type="button"
                        class="rounded-lg border px-4 py-2">Batal</button><button wire:click="processCheckout"
                        wire:loading.attr="disabled" wire:target="processCheckout" type="button"
                        class="cursor-pointer rounded-lg bg-emerald-600 px-4 py-2 text-white hover:bg-emerald-700 disabled:opacity-50"><span
                            wire:loading.remove wire:target="processCheckout">Checkout & Proses</span><span wire:loading
                            wire:target="processCheckout">Memproses...</span></button></div>
            </div>
        </div>
    @endif
    @if ($receiptOrderId)
        <div class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 p-4">
            <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center dark:bg-zinc-800">
                <div class="mx-auto mb-3 w-fit rounded-full bg-emerald-100 p-3 dark:bg-emerald-900/40"><svg
                        class="h-6 w-6 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 13 4 4L19 7" />
                    </svg></div>
                <h3 class="text-lg font-semibold dark:text-white">Checkout Berhasil</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Faktur {{ $receiptInvoiceNo }}</p>
                <p class="mt-1 text-sm font-medium {{ $receiptRemaining > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                    {{ $receiptRemaining > 0 ? 'Sisa tagihan Rp '.number_format($receiptRemaining, 0, ',', '.') : 'LUNAS' }}</p>
                <div class="mt-6 flex justify-center gap-3">
                    <button wire:click="closeReceipt" type="button" class="rounded-lg border px-4 py-2 dark:border-zinc-600 dark:text-white">Tutup</button>
                    <a href="{{ route('sales.transaction.salesOrder.thermal-print', $receiptOrderId) }}" target="_blank"
                        class="inline-flex items-center gap-2 rounded-lg bg-purple-600 px-4 py-2 text-white hover:bg-purple-700"><svg
                            class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2m-12-4h12v8H6v-8Z" />
                        </svg>Cetak Struk</a>
                </div>
            </div>
        </div>
    @endif
</div>
