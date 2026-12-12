@props(['processedIngredients', 'sourceCosts', 'today'])

@php
$inputClass = 'mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700
focus:outline-none focus:ring-2 focus:ring-amber-200';
@endphp

<form method="POST" action="{{ route('processings.store') }}" data-ajax-form
    class="space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
    @csrf
    <x-form.common.form_token_field />

    <div>
        <label for="processed_at" class="block text-sm font-medium text-stone-700">Tanggal pengolahan</label>
        <input id="processed_at" name="processed_at" type="date" required value="{{ $today }}" max="{{ $today }}"
            class="{{ $inputClass }}">
        <p data-error-for="processed_at" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="master_ingredient_code" class="block text-sm font-medium text-stone-700">Bahan olahan</label>
        <select id="master_ingredient_code" name="master_ingredient_code" required autofocus class="{{ $inputClass }}">
            <option value="">Pilih bahan olahan</option>
            @foreach ($processedIngredients as $processed)
            <option value="{{ $processed->master_ingredient_code }}" data-unit="{{ $processed->unit }}"
                data-source-name="{{ $processed->sourceIngredient->name }}"
                data-source-unit="{{ $processed->sourceIngredient->unit }}"
                data-source-cost="{{ $sourceCosts[$processed->master_ingredient_code] ?? '' }}">
                {{ $processed->name }} ({{ $processed->ingredient_code }}, dari
                {{ $processed->sourceIngredient->name }})
            </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-stone-500">Hanya bahan olahan aktif yang bahan sumbernya juga aktif.</p>
        <p data-error-for="master_ingredient_code" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="input_quantity_display" class="block text-sm font-medium text-stone-700">Bahan yang diolah</label>
        <div class="mt-1 flex items-center gap-2">
            <input id="input_quantity_display" type="text" inputmode="decimal" required autocomplete="off"
                data-thousand-input="input_quantity" placeholder="Contoh: 1.000"
                class="block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <input id="input_quantity" name="input_quantity" type="hidden">
            <span id="input-unit" class="w-12 text-sm text-stone-500"></span>
        </div>
        <p class="mt-1 text-xs text-stone-500">Jumlah bahan sumber yang dipakai. Pakai koma untuk desimal.</p>
        <p data-error-for="input_quantity" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="output_quantity_display" class="block text-sm font-medium text-stone-700">Hasil jadi</label>
        <div class="mt-1 flex items-center gap-2">
            <input id="output_quantity_display" type="text" inputmode="decimal" required autocomplete="off"
                data-thousand-input="output_quantity" placeholder="Contoh: 950"
                class="block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <input id="output_quantity" name="output_quantity" type="hidden">
            <span id="output-unit" class="w-12 text-sm text-stone-500"></span>
        </div>
        <p class="mt-1 text-xs text-stone-500">Jumlah bahan olahan yang benar-benar jadi (setelah susut).</p>
        <p data-error-for="output_quantity" class="mt-1 text-sm text-red-600"></p>
    </div>

    <p id="processing-preview" class="min-h-5 text-sm font-medium text-amber-900"></p>

    <div class="flex items-center gap-3">
        <button type="submit"
            class="rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-300 disabled:opacity-60">
            Simpan
        </button>
        <a href="{{ route('processings.index') }}" class="text-sm text-stone-500 hover:underline">Batal</a>
    </div>
</form>

<x-script.processing.script_processing_form />