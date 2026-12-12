@props(['rawIngredients'])

@php
$inputClass = 'mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700
focus:outline-none focus:ring-2 focus:ring-amber-200';
@endphp

<form method="POST" action="{{ route('ingredients.store') }}" data-ajax-form
    class="space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
    @csrf
    <x-form.common.form_token_field />

    <div>
        <label for="ingredient_code" class="block text-sm font-medium text-stone-700">Kode bahan</label>
        <input id="ingredient_code" name="ingredient_code" type="text" maxlength="20" required autofocus data-uppercase
            placeholder="Contoh: BJ-KOPI" class="{{ $inputClass }} uppercase">
        <p class="mt-1 text-xs text-stone-500">Kode singkat buatan Anda. Huruf besar, angka, tanda hubung (-), dan garis
            bawah (_).</p>
        <p data-error-for="ingredient_code" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="name" class="block text-sm font-medium text-stone-700">Nama bahan</label>
        <input id="name" name="name" type="text" maxlength="100" required data-uppercase placeholder="Contoh: BIJI KOPI"
            class="{{ $inputClass }} uppercase">
        <p data-error-for="name" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="unit" class="block text-sm font-medium text-stone-700">Satuan</label>
            <select id="unit" name="unit" required class="{{ $inputClass }}">
                <option value="">Pilih satuan</option>
                @foreach (\App\Models\MasterIngredientModels::UNITS as $unit)
                <option value="{{ $unit }}">{{ $unit }}</option>
                @endforeach
            </select>
            <p data-error-for="unit" class="mt-1 text-sm text-red-600"></p>
        </div>

        <div>
            <label for="type" class="block text-sm font-medium text-stone-700">Jenis</label>
            <select id="type" name="type" required class="{{ $inputClass }}">
                <option value="raw" selected>Mentah (dibeli langsung)</option>
                <option value="processed">Olahan (dibuat dari bahan lain)</option>
            </select>
            <p data-error-for="type" class="mt-1 text-sm text-red-600"></p>
        </div>
    </div>

    <div id="source-field" class="hidden">
        <label for="source_master_ingredient_code" class="block text-sm font-medium text-stone-700">Bahan sumber</label>
        <select id="source_master_ingredient_code" name="source_master_ingredient_code" class="{{ $inputClass }}">
            <option value="">Pilih bahan sumber</option>
            @foreach ($rawIngredients as $raw)
            <option value="{{ $raw->master_ingredient_code }}">
                {{ $raw->name }} ({{ $raw->ingredient_code }}, {{ $raw->unit }})
            </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-stone-500">Bahan mentah yang diolah menjadi bahan ini, misalnya biji kopi untuk
            bubuk kopi.</p>
        <p data-error-for="source_master_ingredient_code" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit"
            class="rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-300 disabled:opacity-60">
            Simpan
        </button>
        <a href="{{ route('ingredients.index') }}" class="text-sm text-stone-500 hover:underline">Batal</a>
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
        sourceSelect.disabled = !isProcessed;
    };

    typeField.addEventListener('change', toggleSource);
    toggleSource();
})();
</script>