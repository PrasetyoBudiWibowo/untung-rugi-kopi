@props(['ingredient', 'rawIngredients', 'locks'])

@php
$inputClass = 'mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700
focus:outline-none focus:ring-2 focus:ring-amber-200';
$lockedClass = 'mt-1 rounded-md bg-stone-100 px-3 py-2 text-sm text-stone-700';
@endphp

<form method="POST" action="{{ route('ingredients.update', $ingredient) }}" data-ajax-form
    class="space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
    @csrf
    @method('PUT')

    <div>
        <label for="ingredient_code" class="block text-sm font-medium text-stone-700">Kode bahan</label>
        <input id="ingredient_code" name="ingredient_code" type="text" maxlength="20" required autofocus data-uppercase
            value="{{ $ingredient->ingredient_code }}" class="{{ $inputClass }} uppercase">
        <p data-error-for="ingredient_code" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="name" class="block text-sm font-medium text-stone-700">Nama bahan</label>
        <input id="name" name="name" type="text" maxlength="100" required data-uppercase value="{{ $ingredient->name }}"
            class="{{ $inputClass }} uppercase">
        <p data-error-for="name" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="unit" class="block text-sm font-medium text-stone-700">Satuan</label>
            @if ($locks['unit_type_locked'])
            <input type="hidden" name="unit" value="{{ $ingredient->unit }}">
            <p class="{{ $lockedClass }}">{{ $ingredient->unit }}</p>
            <p class="mt-1 text-xs text-stone-500">Terkunci karena bahan sudah dipakai.</p>
            @else
            <select id="unit" name="unit" required class="{{ $inputClass }}">
                @foreach (\App\Models\MasterIngredientModels::UNITS as $unit)
                <option value="{{ $unit }}" @selected($ingredient->unit === $unit)>{{ $unit }}</option>
                @endforeach
            </select>
            @endif
            <p data-error-for="unit" class="mt-1 text-sm text-red-600"></p>
        </div>

        <div>
            <label for="type" class="block text-sm font-medium text-stone-700">Jenis</label>
            @if ($locks['unit_type_locked'])
            <input id="type" type="hidden" name="type" value="{{ $ingredient->type }}">
            <p class="{{ $lockedClass }}">{{ $ingredient->isProcessed() ? 'Olahan' : 'Mentah' }}</p>
            <p class="mt-1 text-xs text-stone-500">Terkunci karena bahan sudah dipakai.</p>
            @else
            <select id="type" name="type" required class="{{ $inputClass }}">
                <option value="raw" @selected($ingredient->type === 'raw')>Mentah (dibeli langsung)</option>
                <option value="processed" @selected($ingredient->type === 'processed')>Olahan (dibuat dari bahan lain)
                </option>
            </select>
            @endif
            <p data-error-for="type" class="mt-1 text-sm text-red-600"></p>
        </div>
    </div>

    <div id="source-field" class="{{ $ingredient->isProcessed() ? '' : 'hidden' }}">
        <label for="source_master_ingredient_code" class="block text-sm font-medium text-stone-700">Bahan sumber</label>
        @if ($locks['source_locked'])
        <input type="hidden" name="source_master_ingredient_code"
            value="{{ $ingredient->source_master_ingredient_code }}">
        <p class="{{ $lockedClass }}">
            {{ $ingredient->sourceIngredient?->name }} ({{ $ingredient->sourceIngredient?->ingredient_code }})
        </p>
        <p class="mt-1 text-xs text-stone-500">Terkunci karena sudah ada catatan pengolahan.</p>
        @else
        <select id="source_master_ingredient_code" name="source_master_ingredient_code" class="{{ $inputClass }}">
            <option value="">Pilih bahan sumber</option>
            @foreach ($rawIngredients as $raw)
            <option value="{{ $raw->master_ingredient_code }}" @selected($ingredient->source_master_ingredient_code ===
                $raw->master_ingredient_code)>
                {{ $raw->name }} ({{ $raw->ingredient_code }}, {{ $raw->unit }})
            </option>
            @endforeach
        </select>
        @endif
        <p data-error-for="source_master_ingredient_code" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit"
            class="rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-300 disabled:opacity-60">
            Simpan Perubahan
        </button>
        <a href="{{ route('ingredients.show', $ingredient) }}" class="text-sm text-stone-500 hover:underline">Batal</a>
    </div>
</form>

<script>
(function() {
    const typeField = document.getElementById('type');
    const sourceBox = document.getElementById('source-field');
    const sourceSelect = document.getElementById('source_master_ingredient_code');

    const toggleSource = function() {
        const isProcessed = typeField.value === 'processed';

        sourceBox.classList.toggle('hidden', !isProcessed);

        if (sourceSelect) {
            sourceSelect.disabled = !isProcessed;
        }
    };

    typeField.addEventListener('change', toggleSource);
    toggleSource();
})();
</script>