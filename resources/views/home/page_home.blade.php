@extends('layouts.layout_app')

@section('title', 'Ringkasan Untung Rugi')

@section('content')
<div>
    <h1 class="text-2xl font-bold text-stone-900">Ringkasan Untung Rugi</h1>
    <p class="text-sm text-stone-500">
        Modal per gelas dihitung dari harga pembelian terbaru dan resep. Persen untung dihitung dari harga jual.
        Hanya menu aktif yang ditampilkan.
    </p>
</div>

<div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <x-card.summary.card_stat_summary label="Menu aktif" :value="$counts['all']" tone="stone" />
    <x-card.summary.card_stat_summary label="Rugi" :value="$counts['loss']" tone="red" />
    <x-card.summary.card_stat_summary label="Data belum lengkap" :value="$counts['incomplete']" tone="amber" />
    <x-card.summary.card_stat_summary label="Untung" :value="$counts['profit']" tone="green" />
</div>

<form method="GET" action="{{ route('home') }}"
    class="mt-5 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200">
    <div>
        <label for="status" class="block text-xs font-medium text-stone-600">Tampilkan</label>
        <select id="status" name="status"
            class="mt-1 block rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <option value="all" @selected($filters['status']==='all' )>Semua menu</option>
            <option value="loss" @selected($filters['status']==='loss' )>Rugi saja</option>
            <option value="incomplete" @selected($filters['status']==='incomplete' )>Data belum lengkap</option>
            <option value="profit" @selected($filters['status']==='profit' )>Untung saja</option>
        </select>
    </div>

    <div>
        <label for="target" class="block text-xs font-medium text-stone-600">Target untung (%), opsional</label>
        <input id="target" name="target" type="text" inputmode="decimal" value="{{ $filters['target'] }}"
            placeholder="Contoh: 40"
            class="mt-1 block w-40 rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
    </div>

    <div class="flex items-center gap-2">
        <button type="submit"
            class="rounded-md bg-stone-800 px-4 py-2 text-sm font-semibold text-white hover:bg-stone-900">
            Terapkan
        </button>
        <a href="{{ route('home') }}" class="text-sm text-stone-500 hover:underline">Atur ulang</a>
    </div>
</form>

@if ($target !== null)
<p class="mt-3 text-sm text-stone-600">
    Saran harga jual: harga yang memberi untung {{ $filters['target'] }}% dari harga jual, dibulatkan ke atas ke
    kelipatan Rp500.
</p>
@endif

<div class="mt-5">
    @if ($counts['all'] === 0)
    <div class="rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-stone-200">
        <p class="font-medium text-stone-800">Belum ada menu aktif.</p>
        <p class="mt-1 text-sm text-stone-500">
            Mulai dari menu <a href="{{ route('ingredients.index') }}" class="text-amber-800 hover:underline">Bahan</a>,
            catat <a href="{{ route('purchases.index') }}" class="text-amber-800 hover:underline">Pembelian</a>,
            lalu buat <a href="{{ route('menus.create') }}" class="text-amber-800 hover:underline">Menu</a> beserta
            resepnya.
        </p>
    </div>
    @else
    <x-table.summary.table_ringkasan_untung_rugi :rows="$rows" :target="$target" />
    @endif
</div>
@endsection