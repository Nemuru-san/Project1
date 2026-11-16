{{-- Badge status transaksi penjualan. `model` adalah instance model yang punya statusLabel(). --}}
@props(['model'])

@php
    $color = match (strtolower((string) $model->status)) {
        'draft' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/40 dark:text-yellow-300',
        'confirmed' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
        'ordered', 'shipped', 'invoiced' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
        'paid' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
        'partial paid', 'partial_invoiced' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300',
        'cancelled' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
        default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
    };
@endphp

@if (method_exists($model, 'trashed') && $model->trashed() && strtolower((string) $model->status) !== 'cancelled')
    <span class="whitespace-nowrap rounded-full bg-red-100 px-2.5 py-1 text-xs text-red-700 dark:bg-red-900/40 dark:text-red-300">Terhapus</span>
@else
    <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs {{ $color }}">{{ $model->statusLabel() }}</span>
@endif
