@extends('layouts.layout_app')

@section('title', 'Pembelian')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">Pembelian</h1>
        <p class="text-sm text-stone-500">Catatan pembelian bahan. Harga terbaru dipakai untuk menghitung modal.</p>
    </div>
    <a href="{{ route('purchases.create') }}"
        class="rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900">
        Catat Pembelian
    </a>
</div>

<form method="GET" action="{{ route('purchases.index') }}"
    class="mt-5 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200">
    <div class="min-w-48 flex-1">
        <label for="ingredient" class="block text-xs font-medium text-stone-600">Bahan</label>
        <select id="ingredient" name="ingredient"
            class="mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <option value="">Semua bahan</option>
            @foreach ($ingredients as $ingredient)
            <option value="{{ $ingredient->master_ingredient_code }}" @selected($filters['ingredient']===$ingredient->
                master_ingredient_code)>
                {{ $ingredient->name }} ({{ $ingredient->ingredient_code }})
            </option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="from" class="block text-xs font-medium text-stone-600">Dari tanggal</label>
        <input id="from" name="from" type="date" value="{{ $filters['from'] }}"
            class="mt-1 block rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
    </div>

    <div>
        <label for="to" class="block text-xs font-medium text-stone-600">Sampai tanggal</label>
        <input id="to" name="to" type="date" value="{{ $filters['to'] }}"
            class="mt-1 block rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
    </div>

    <div>
        <label for="status" class="block text-xs font-medium text-stone-600">Status</label>
        <select id="status" name="status"
            class="mt-1 block rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <option value="active" @selected($filters['status']==='active' )>Aktif</option>
            <option value="cancelled" @selected($filters['status']==='cancelled' )>Dibatalkan</option>
            <option value="all" @selected($filters['status']==='all' )>Semua</option>
        </select>
    </div>

    <div class="flex items-center gap-2">
        <button type="submit"
            class="rounded-md bg-stone-800 px-4 py-2 text-sm font-semibold text-white hover:bg-stone-900">
            Cari
        </button>
        <a href="{{ route('purchases.index') }}" class="text-sm text-stone-500 hover:underline">Atur ulang</a>
    </div>
</form>

<div class="mt-5 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
    <table class="min-w-full divide-y divide-stone-200 text-sm">
        <thead class="bg-stone-50 text-left text-xs font-semibold uppercase tracking-wide text-stone-500">
            <tr>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Kode</th>
                <th class="px-4 py-3">Bahan</th>
                <th class="px-4 py-3">Jumlah</th>
                <th class="px-4 py-3">Total harga</th>
                <th class="px-4 py-3">Harga per satuan</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @forelse ($purchases as $purchase)
            <tr class="{{ $purchase->status === 'cancelled' ? 'text-stone-400' : '' }}">
                <td class="whitespace-nowrap px-4 py-3">{{ $purchase->purchased_at->translatedFormat('d M Y') }}</td>
                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">{{ $purchase->trx_purchase_code }}</td>
                <td class="px-4 py-3 font-medium">{{ $purchase->ingredient->name }}</td>
                <td class="whitespace-nowrap px-4 py-3">
                    <x-text.common.text_quantity :value="$purchase->quantity" /> {{ $purchase->ingredient->unit }}
                </td>
                <td class="whitespace-nowrap px-4 py-3">
                    <x-text.common.text_rupiah :value="$purchase->total_price" />
                </td>
                <td class="whitespace-nowrap px-4 py-3">
                    <x-text.common.text_rupiah :value="$unitPrices[$purchase->trx_purchase_code]" :decimals="2" />
                    <span class="text-stone-400">/ {{ $purchase->ingredient->unit }}</span>
                </td>
                <td class="px-4 py-3">
                    <x-badge.purchase.badge_purchase_status :status="$purchase->status" />
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-right">
                    <a href="{{ route('purchases.show', $purchase) }}" class="text-amber-800 hover:underline">Detail</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="px-4 py-10 text-center text-stone-500">
                    Belum ada pembelian yang cocok. Klik "Catat Pembelian" untuk mulai.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $purchases->links() }}
</div>
@endsection