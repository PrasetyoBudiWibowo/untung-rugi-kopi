@props(['menu', 'ingredients'])

@php
$inputClass = 'mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700
focus:outline-none focus:ring-2 focus:ring-amber-200';
@endphp

<form method="POST" action="{{ route('recipe-items.store', $menu->master_menu_code) }}" data-ajax-form
    class="space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
    @csrf
    <x-form.common.form_token_field />

    <div>
        <label for="master_ingredient_code" class="block text-sm font-medium text-stone-700">Bahan</label>
        <select id="master_ingredient_code" name="master_ingredient_code" required autofocus class="{{ $inputClass }}">
            <option value="">Pilih bahan</option>
            @foreach ($ingredients as $ingredient)
            <option value="{{ $ingredient->master_ingredient_code }}" data-unit="{{ $ingredient->unit }}">
                {{ $ingredient->name }} ({{ $ingredient->ingredient_code }}, {{ $ingredient->unit }},
                {{ $ingredient->isProcessed() ? 'olahan' : 'mentah' }})
            </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-stone-500">Hanya bahan aktif yang belum ada di resep ini.</p>
        <p data-error-for="master_ingredient_code" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="quantity_display" class="block text-sm font-medium text-stone-700">Jumlah per gelas</label>
        <div class="mt-1 flex items-center gap-2">
            <input id="quantity_display" type="text" inputmode="decimal" required autocomplete="off"
                data-thousand-input="quantity" data-allow-decimal placeholder="Contoh: 18"
                class="block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <input id="quantity" name="quantity" type="hidden">
            <span id="quantity-unit" class="w-12 text-sm text-stone-500"></span>
        </div>
        <p class="mt-1 text-xs text-stone-500">Pakai koma untuk desimal, misalnya 0,5.</p>
        <p data-error-for="quantity" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit"
            class="rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-300 disabled:opacity-60">
            Simpan
        </button>
        <a href="{{ route('menus.show', $menu) }}" class="text-sm text-stone-500 hover:underline">Batal</a>
    </div>
</form>

<script>
    (function() {
        const ingredientField = document.getElementById('master_ingredient_code');
        const unitLabel = document.getElementById('quantity-unit');

        if (!ingredientField || !unitLabel) {
            return;
        }

        const refreshUnit = function() {
            const option = ingredientField.options[ingredientField.selectedIndex];

            unitLabel.textContent = option && option.dataset.unit ? option.dataset.unit : '';
        };

        ingredientField.addEventListener('change', refreshUnit);
        refreshUnit();
    })();
</script>