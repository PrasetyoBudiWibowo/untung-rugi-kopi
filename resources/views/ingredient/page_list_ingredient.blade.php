@extends('layouts.layout_app')

@section('title', 'Bahan')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">Bahan</h1>
        <p class="text-sm text-stone-500">Daftar bahan mentah dan bahan olahan beserta biaya per satuannya.</p>
    </div>
    <a href="{{ route('ingredients.create') }}"
        class="rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900">
        Tambah Bahan
    </a>
</div>

<form method="GET" action="{{ route('ingredients.index') }}"
    class="mt-5 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200">
    <div class="min-w-48 flex-1">
        <label for="q" class="block text-xs font-medium text-stone-600">Cari kode atau nama</label>
        <input id="q" name="q" type="text" value="{{ $filters['q'] }}" placeholder="Contoh: kopi"
            class="mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
    </div>

    <div>
        <label for="status" class="block text-xs font-medium text-stone-600">Status</label>
        <select id="status" name="status"
            class="mt-1 block rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <option value="active" @selected($filters['status']==='active' )>Aktif</option>
            <option value="inactive" @selected($filters['status']==='inactive' )>Nonaktif</option>
            <option value="all" @selected($filters['status']==='all' )>Semua</option>
        </select>
    </div>

    <div>
        <label for="type" class="block text-xs font-medium text-stone-600">Jenis</label>
        <select id="type" name="type"
            class="mt-1 block rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <option value="all" @selected($filters['type']==='all' )>Semua</option>
            <option value="raw" @selected($filters['type']==='raw' )>Mentah</option>
            <option value="processed" @selected($filters['type']==='processed' )>Olahan</option>
        </select>
    </div>

    <div class="flex items-center gap-2">
        <button type="submit"
            class="rounded-md bg-stone-800 px-4 py-2 text-sm font-semibold text-white hover:bg-stone-900">
            Cari
        </button>
        <a href="{{ route('ingredients.index') }}" class="text-sm text-stone-500 hover:underline">Atur ulang</a>
    </div>
</form>

<div class="mt-5 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
    <table class="min-w-full divide-y divide-stone-200 text-sm">
        <thead class="bg-stone-50 text-left text-xs font-semibold uppercase tracking-wide text-stone-500">
            <tr>
                <th class="px-4 py-3">Kode</th>
                <th class="px-4 py-3">Nama</th>
                <th class="px-4 py-3">Satuan</th>
                <th class="px-4 py-3">Jenis</th>
                <th class="px-4 py-3">Biaya per satuan</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @forelse ($ingredients as $ingredient)
            @php
            $cost = $costs[$ingredient->master_ingredient_code];
            @endphp
            <tr>
                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-stone-600">
                    {{ $ingredient->ingredient_code }}
                </td>
                <td class="px-4 py-3 font-medium text-stone-900">
                    <a href="{{ route('ingredients.show', $ingredient) }}"
                        class="hover:underline">{{ $ingredient->name }}</a>
                </td>
                <td class="px-4 py-3">{{ $ingredient->unit }}</td>
                <td class="px-4 py-3">{{ $ingredient->isProcessed() ? 'Olahan' : 'Mentah' }}</td>
                <td class="px-4 py-3">
                    @if ($cost['cost'] !== null)
                    <x-text.common.text_rupiah :value="$cost['cost']" :decimals="2" />
                    <span class="text-stone-400">/ {{ $ingredient->unit }}</span>
                    @else
                    <span class="text-amber-700">{{ ucfirst($cost['reason']) }}</span>
                    @endif
                </td>
                <td class="px-4 py-3">
                    <x-badge.common.badge_active_status :active="$ingredient->is_active" />
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-right">
                    <a href="{{ route('ingredients.show', $ingredient) }}"
                        class="text-amber-800 hover:underline">Detail</a>
                    <a href="{{ route('ingredients.edit', $ingredient) }}"
                        class="ml-3 text-amber-800 hover:underline">Ubah</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-4 py-10 text-center text-stone-500">
                    Belum ada bahan yang cocok. Klik "Tambah Bahan" untuk mulai.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $ingredients->links() }}
</div>
@endsection