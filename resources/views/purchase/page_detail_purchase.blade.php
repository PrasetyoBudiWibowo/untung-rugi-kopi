@extends('layouts.layout_app')

@section('title', 'Pembelian ' . $purchase->trx_purchase_code)

@section('content')
<a href="{{ route('purchases.index') }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke daftar
    pembelian</a>

<div class="mt-3 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">{{ $purchase->ingredient->name }}</h1>
        <p class="mt-1 flex items-center gap-2 text-sm text-stone-500">
            <span>{{ $purchase->trx_purchase_code }} &middot;
                {{ $purchase->purchased_at->translatedFormat('d M Y') }}</span>
            <x-badge.purchase.badge_purchase_status :status="$purchase->status" />
        </p>
    </div>

    @if ($purchase->status === 'active')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('purchases.edit', $purchase) }}"
            class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-50">
            Ubah
        </a>
        <button type="button" id="cancel-dialog-open"
            class="rounded-md border border-red-300 bg-white px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
            Batalkan
        </button>
    </div>
    @endif
</div>

<div class="mt-4">
    <x-alert.common.alert_ajax_message />
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">Informasi</h2>
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Bahan</dt>
                <dd class="font-medium">
                    <a href="{{ route('ingredients.show', $purchase->ingredient) }}"
                        class="text-amber-800 hover:underline">
                        {{ $purchase->ingredient->name }}
                    </a>
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Tanggal pembelian</dt>
                <dd class="font-medium">{{ $purchase->purchased_at->translatedFormat('d M Y') }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Jumlah</dt>
                <dd class="font-medium">
                    <x-text.common.text_quantity :value="$purchase->quantity" /> {{ $purchase->ingredient->unit }}
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Total harga</dt>
                <dd class="font-medium">
                    <x-text.common.text_rupiah :value="$purchase->total_price" />
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Harga per satuan</dt>
                <dd class="font-medium">
                    <x-text.common.text_rupiah :value="$unitPrice" :decimals="2" />
                    <span class="text-stone-400">/ {{ $purchase->ingredient->unit }}</span>
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Dicatat</dt>
                <dd class="text-right">
                    {{ $purchase->createdBy?->name ?? 'Sistem' }}<br>
                    <span
                        class="text-xs text-stone-500">{{ $purchase->created_at->translatedFormat('d M Y, H:i') }}</span>
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Terakhir diubah</dt>
                <dd class="text-right">
                    {{ $purchase->updatedBy?->name ?? 'Sistem' }}<br>
                    <span
                        class="text-xs text-stone-500">{{ $purchase->updated_at->translatedFormat('d M Y, H:i') }}</span>
                </dd>
            </div>
        </dl>
    </section>

    <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">Pengaruh ke modal</h2>

        @if ($purchase->status === 'cancelled')
        <p class="mt-3 text-sm text-stone-600">
            Pembelian ini sudah dibatalkan, jadi <span class="font-semibold">tidak dihitung</span> dalam modal.
        </p>
        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Dibatalkan oleh</dt>
                <dd class="text-right">
                    {{ $purchase->cancelledBy?->name ?? 'Sistem' }}<br>
                    <span
                        class="text-xs text-stone-500">{{ $purchase->cancelled_at->translatedFormat('d M Y, H:i') }}</span>
                </dd>
            </div>
            <div>
                <dt class="text-stone-500">Alasan</dt>
                <dd class="mt-1 rounded-md bg-stone-50 px-3 py-2">{{ $purchase->cancel_reason }}</dd>
            </div>
        </dl>
        @elseif ($isLatest)
        <p class="mt-3 text-sm text-green-800">
            Ini pembelian <span class="font-semibold">terbaru</span> untuk {{ $purchase->ingredient->name }}.
            Harga per satuan di atas dipakai untuk menghitung modal menu.
        </p>
        @else
        <p class="mt-3 text-sm text-stone-600">
            Sudah ada pembelian yang lebih baru untuk {{ $purchase->ingredient->name }},
            jadi pembelian ini tidak memengaruhi modal saat ini.
        </p>
        @endif
    </section>
</div>

<h2 class="mt-8 text-lg font-semibold text-stone-900">Riwayat perubahan</h2>
<div class="mt-3">
    <x-table.purchase.table_riwayat_purchase :riwayat="$riwayat" />
</div>

@if ($purchase->status === 'active')
<x-modal.purchase.modal_cancel_purchase :purchase="$purchase" />
@endif

<x-script.common.script_ajax_form />
@endsection