@extends('layouts.layout_app')

@section('title', 'Menu')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">Menu</h1>
        <p class="text-sm text-stone-500">Daftar menu beserta harga jual. Resep dan modal per gelas ada di halaman
            detail.</p>
    </div>
    <a href="{{ route('menus.create') }}"
        class="rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900">
        Tambah Menu
    </a>
</div>

<form method="GET" action="{{ route('menus.index') }}"
    class="mt-5 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200">
    <div class="min-w-48 flex-1">
        <label for="q" class="block text-xs font-medium text-stone-600">Cari kode atau nama</label>
        <input id="q" name="q" type="text" value="{{ $filters['q'] }}" placeholder="Contoh: kopi susu"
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

    <div class="flex items-center gap-2">
        <button type="submit"
            class="rounded-md bg-stone-800 px-4 py-2 text-sm font-semibold text-white hover:bg-stone-900">
            Cari
        </button>
        <a href="{{ route('menus.index') }}" class="text-sm text-stone-500 hover:underline">Atur ulang</a>
    </div>
</form>

<div class="mt-5 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
    <table class="min-w-full divide-y divide-stone-200 text-sm">
        <thead class="bg-stone-50 text-left text-xs font-semibold uppercase tracking-wide text-stone-500">
            <tr>
                <th class="px-4 py-3">Kode</th>
                <th class="px-4 py-3">Nama</th>
                <th class="px-4 py-3">Harga jual</th>
                <th class="px-4 py-3">Bahan di resep</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @forelse ($menus as $menu)
            <tr class="{{ $menu->is_active ? '' : 'text-stone-400' }}">
                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">{{ $menu->menu_code }}</td>
                <td class="px-4 py-3 font-medium">{{ $menu->name }}</td>
                <td class="whitespace-nowrap px-4 py-3">
                    <x-text.common.text_rupiah :value="$menu->selling_price" />
                </td>
                <td class="whitespace-nowrap px-4 py-3">
                    @if ($menu->active_recipe_count === 0)
                    <span class="text-amber-700">Belum ada</span>
                    @else
                    {{ $menu->active_recipe_count }} bahan
                    @endif
                </td>
                <td class="px-4 py-3">
                    <x-badge.common.badge_active_status :active="$menu->is_active" />
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-right">
                    <a href="{{ route('menus.show', $menu) }}" class="text-amber-800 hover:underline">Detail</a>
                    <a href="{{ route('menus.edit', $menu) }}" class="ml-3 text-amber-800 hover:underline">Ubah</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-4 py-10 text-center text-stone-500">
                    Belum ada menu yang cocok. Klik "Tambah Menu" untuk mulai.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $menus->links() }}
</div>
@endsection