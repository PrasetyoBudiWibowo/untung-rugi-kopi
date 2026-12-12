@props(['recipeItem'])

@php
$quantityText = rtrim(rtrim(number_format((float) $recipeItem->quantity, 3, ',', ''), '0'), ',');
@endphp

<form method="POST" action="{{ route('recipe-items.update', $recipeItem) }}" data-ajax-form
    class="space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
    @csrf
    @method('PUT')

    <div>
        <label class="block text-sm font-medium text-stone-700">Bahan</label>
        <p class="mt-1 rounded-md bg-stone-100 px-3 py-2 text-sm text-stone-700">
            {{ $recipeItem->ingredient->name }} ({{ $recipeItem->ingredient->ingredient_code }},
            {{ $recipeItem->ingredient->unit }})
        </p>
        <p class="mt-1 text-xs text-stone-500">Bahan tidak bisa diganti. Kalau salah memilih bahan, lepas bahan ini dari
            resep lalu tambahkan bahan yang benar.</p>
    </div>

    <div>
        <label for="quantity_display" class="block text-sm font-medium text-stone-700">Jumlah per gelas</label>
        <div class="mt-1 flex items-center gap-2">
            <input id="quantity_display" type="text" inputmode="decimal" required autofocus autocomplete="off"
                data-thousand-input="quantity" data-allow-decimal
                value="{{ rtrim(rtrim(number_format((float) $recipeItem->quantity, 3, ',', '.'), '0'), ',') }}"
                class="block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <input id="quantity" name="quantity" type="hidden" value="{{ $quantityText }}">
            <span class="w-12 text-sm text-stone-500">{{ $recipeItem->ingredient->unit }}</span>
        </div>
        <p data-error-for="quantity" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit"
            class="rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-300 disabled:opacity-60">
            Simpan Perubahan
        </button>
        <a href="{{ route('menus.show', $recipeItem->master_menu_code) }}"
            class="text-sm text-stone-500 hover:underline">Batal</a>
    </div>
</form>