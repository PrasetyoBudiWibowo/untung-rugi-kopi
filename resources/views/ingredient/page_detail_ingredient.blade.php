@extends('layouts.layout_app')

@section('title', $ingredient->name)

@section('content')
<a href="{{ route('ingredients.index') }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke daftar
    bahan</a>

<div class="mt-3 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">{{ $ingredient->name }}</h1>
        <p class="mt-1 flex items-center gap-2 text-sm text-stone-500">
            <span>Kode {{ $ingredient->ingredient_code }}</span>
            <x-badge_active_status :active="$ingredient->is_active" />
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('ingredients.edit', $ingredient) }}"
            class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-50">
            Ubah
        </a>

        @if ($ingredient->is_active)
        <form method="POST" action="{{ route('ingredients.deactivate', $ingredient) }}"
            onsubmit="return confirm('Nonaktifkan bahan ini?');">
            @csrf
            <button type="submit"
                class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-50">
                Nonaktifkan
            </button>
        </form>
        @else
        <form method="POST" action="{{ route('ingredients.activate', $ingredient) }}">
            @csrf
            <button type="submit"
                class="rounded-md border border-green-300 bg-white px-3 py-2 text-sm font-medium text-green-800 hover:bg-green-50">
                Aktifkan
            </button>
        </form>
        @endif

        @unless ($usage['is_used'])
        <form method="POST" action="{{ route('ingredients.destroy', $ingredient) }}"
            onsubmit="return confirm('Hapus bahan ini secara permanen? Tindakan ini tidak bisa dibatalkan.');">
            @csrf
            @method('DELETE')
            <button type="submit"
                class="rounded-md border border-red-300 bg-white px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                Hapus
            </button>
        </form>
        @endunless
    </div>
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">Informasi</h2>
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Satuan</dt>
                <dd class="font-medium">{{ $ingredient->unit }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Jenis</dt>
                <dd class="font-medium">{{ $ingredient->isProcessed() ? 'Olahan' : 'Mentah' }}</dd>
            </div>
            @if ($ingredient->isProcessed())
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Bahan sumber</dt>
                <dd class="font-medium">
                    @if ($ingredient->sourceIngredient)
                    <a href="{{ route('ingredients.show', $ingredient->sourceIngredient) }}"
                        class="text-amber-800 hover:underline">
                        {{ $ingredient->sourceIngredient->name }}
                    </a>
                    @else
                    -
                    @endif
                </dd>
            </div>
            @endif
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Dibuat</dt>
                <dd class="text-right">
                    {{ $ingredient->createdBy?->name ?? 'Sistem' }}<br>
                    <span
                        class="text-xs text-stone-500">{{ $ingredient->created_at->translatedFormat('d M Y, H:i') }}</span>
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Terakhir diubah</dt>
                <dd class="text-right">
                    {{ $ingredient->updatedBy?->name ?? 'Sistem' }}<br>
                    <span
                        class="text-xs text-stone-500">{{ $ingredient->updated_at->translatedFormat('d M Y, H:i') }}</span>
                </dd>
            </div>
        </dl>
    </section>

    <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">Biaya dan pemakaian</h2>

        <p class="mt-3 text-sm text-stone-500">Biaya per satuan saat ini</p>
        <p class="text-2xl font-bold text-stone-900">
            @if ($unitCost['cost'] !== null)
            <x-text_rupiah :value="$unitCost['cost']" :decimals="2" />
            <span class="text-base font-normal text-stone-400">/ {{ $ingredient->unit }}</span>
            @else
            <span class="text-lg font-semibold text-amber-700">{{ ucfirst($unitCost['reason']) }}</span>
            @endif
        </p>

        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Pembelian aktif</dt>
                <dd class="font-medium">{{ $usage['purchase_count'] }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Pengolahan aktif</dt>
                <dd class="font-medium">{{ $usage['batch_count'] }}</dd>
            </div>
        </dl>

        <div class="mt-4 text-sm">
            <p class="text-stone-500">Dipakai di menu</p>
            @if ($usage['menus']->isEmpty())
            <p class="text-stone-400">Belum dipakai di resep mana pun.</p>
            @else
            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                @foreach ($usage['menus'] as $menu)
                <li>
                    {{ $menu->name }}
                    @unless ($menu->is_active)
                    <span class="text-xs text-stone-400">(nonaktif)</span>
                    @endunless
                </li>
                @endforeach
            </ul>
            @endif
        </div>

        @if ($usage['processed_ingredients']->isNotEmpty())
        <div class="mt-4 text-sm">
            <p class="text-stone-500">Menjadi sumber bahan olahan</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                @foreach ($usage['processed_ingredients'] as $processed)
                <li>
                    <a href="{{ route('ingredients.show', $processed) }}"
                        class="text-amber-800 hover:underline">{{ $processed->name }}</a>
                    @unless ($processed->is_active)
                    <span class="text-xs text-stone-400">(nonaktif)</span>
                    @endunless
                </li>
                @endforeach
            </ul>
        </div>
        @endif
    </section>
</div>

<h2 class="mt-8 text-lg font-semibold text-stone-900">Riwayat perubahan</h2>
<div class="mt-3">
    <x-table_riwayat_ingredient :riwayat="$riwayat" />
</div>
@endsection