@extends('layouts.layout_app')

@section('title', $menu->name)

@section('content')
<a href="{{ route('menus.index') }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke daftar menu</a>

<div class="mt-3 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">{{ $menu->name }}</h1>
        <p class="mt-1 flex items-center gap-2 text-sm text-stone-500">
            <span>Kode {{ $menu->menu_code }}</span>
            <x-badge.common.badge_active_status :active="$menu->is_active" />
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('menus.edit', $menu) }}"
            class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-50">
            Ubah
        </a>

        @if ($menu->is_active)
        <form method="POST" action="{{ route('menus.deactivate', $menu) }}" data-ajax-form
            data-confirm="Nonaktifkan menu ini? Datanya tetap tersimpan.">
            @csrf
            <button type="submit"
                class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-50 disabled:opacity-60">
                Nonaktifkan
            </button>
        </form>
        @else
        <form method="POST" action="{{ route('menus.activate', $menu) }}" data-ajax-form>
            @csrf
            <button type="submit"
                class="rounded-md border border-green-300 bg-white px-3 py-2 text-sm font-medium text-green-800 hover:bg-green-50 disabled:opacity-60">
                Aktifkan
            </button>
        </form>
        @endif
    </div>
</div>

<div class="mt-4">
    <x-alert.common.alert_ajax_message />
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">Informasi</h2>
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Harga jual</dt>
                <dd class="font-medium">
                    <x-text.common.text_rupiah :value="$menu->selling_price" />
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Dibuat</dt>
                <dd class="text-right">
                    {{ $menu->createdBy?->name ?? 'Sistem' }}<br>
                    <span class="text-xs text-stone-500">{{ $menu->created_at->translatedFormat('d M Y, H:i') }}</span>
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Terakhir diubah</dt>
                <dd class="text-right">
                    {{ $menu->updatedBy?->name ?? 'Sistem' }}<br>
                    <span class="text-xs text-stone-500">{{ $menu->updated_at->translatedFormat('d M Y, H:i') }}</span>
                </dd>
            </div>
        </dl>
    </section>

    <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">Untung rugi per gelas</h2>

        @if ($cost['is_complete'])
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Total modal</dt>
                <dd class="font-medium">
                    <x-text.common.text_rupiah :value="$cost['total_cost']" :decimals="2" />
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Harga jual</dt>
                <dd class="font-medium">
                    <x-text.common.text_rupiah :value="$cost['selling_price']" :decimals="2" />
                </dd>
            </div>
            <div class="flex justify-between gap-4 border-t border-stone-100 pt-2">
                <dt class="font-semibold text-stone-700">{{ $cost['is_loss'] ? 'Rugi' : 'Untung' }}</dt>
                <dd class="font-bold {{ $cost['is_loss'] ? 'text-red-700' : 'text-green-700' }}">
                    <x-text.common.text_rupiah :value="$cost['profit']" :decimals="2" />
                    @if ($cost['profit_percent'] !== null)
                    ({{ number_format((float) $cost['profit_percent'], 2, ',', '.') }}%)
                    @endif
                </dd>
            </div>
        </dl>

        @if ($cost['is_loss'])
        <p class="mt-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">
            Menu ini <span class="font-semibold">rugi</span>: modal per gelas lebih besar dari harga jual.
        </p>
        @endif
        @else
        <p class="mt-3 text-sm text-amber-800">Modal belum bisa dihitung lengkap:</p>
        <ul class="mt-2 list-inside list-disc text-sm text-amber-800">
            @foreach ($cost['issues'] as $issue)
            <li>{{ $issue }}</li>
            @endforeach
        </ul>
        @endif

        <p class="mt-3 text-xs text-stone-500">Persen untung dihitung dari harga jual.</p>
    </section>
</div>

<div class="mt-8 flex flex-wrap items-center justify-between gap-3">
    <h2 class="text-lg font-semibold text-stone-900">Resep per gelas</h2>
    <a href="{{ route('recipe-items.create', $menu) }}"
        class="rounded-md bg-amber-800 px-3 py-2 text-sm font-semibold text-white hover:bg-amber-900">
        Tambah Bahan
    </a>
</div>
<div class="mt-3">
    <x-table.menu.table_resep_menu :recipe-items="$recipeItems" :cost="$cost" />
</div>

<h2 class="mt-8 text-lg font-semibold text-stone-900">Riwayat menu</h2>
<div class="mt-3">
    <x-table.menu.table_riwayat_menu :riwayat="$riwayat" />
</div>

<h2 class="mt-8 text-lg font-semibold text-stone-900">Riwayat resep</h2>
<div class="mt-3">
    <x-table.recipe.table_riwayat_recipe_item :riwayat="$riwayatResep" />
</div>

<x-script.common.script_ajax_form />
@endsection