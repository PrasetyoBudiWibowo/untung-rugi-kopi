@props(['processing', 'sourceCost' => null, 'today'])

@php
$inputClass = 'mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700
focus:outline-none focus:ring-2 focus:ring-amber-200';
$source = $processing->ingredient->sourceIngredient;
$inputText = rtrim(rtrim(number_format((float) $processing->input_quantity, 3, ',', ''), '0'), ',');
$outputText = rtrim(rtrim(number_format((float) $processing->output_quantity, 3, ',', ''), '0'), ',');
@endphp

<form method="POST" action="{{ route('processings.update', $processing) }}" data-ajax-form
    class="space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
    @csrf
    @method('PUT')

    <div>
        <label class="block text-sm font-medium text-stone-700">Bahan olahan</label>
        <p class="mt-1 rounded-md bg-stone-100 px-3 py-2 text-sm text-stone-700">
            {{ $processing->ingredient->name }} ({{ $processing->ingredient->ingredient_code }}
            @if ($source), dari {{ $source->name }} @endif)
        </p>
        <p class="mt-1 text-xs text-stone-500">Bahan tidak bisa diganti. Kalau salah memilih bahan, batalkan pengolahan
            ini lalu catat ulang.</p>
    </div>

    <div>
        <label for="processed_at" class="block text-sm font-medium text-stone-700">Tanggal pengolahan</label>
        <input id="processed_at" name="processed_at" type="date" required autofocus
            value="{{ $processing->processed_at->format('Y-m-d') }}" max="{{ $today }}" class="{{ $inputClass }}">
        <p data-error-for="processed_at" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="input_quantity_display" class="block text-sm font-medium text-stone-700">Bahan yang diolah</label>
        <div class="mt-1 flex items-center gap-2">
            <input id="input_quantity_display" type="text" inputmode="decimal" required autocomplete="off"
                data-thousand-input="input_quantity"
                value="{{ rtrim(rtrim(number_format((float) $processing->input_quantity, 3, ',', '.'), '0'), ',') }}"
                class="block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <input id="input_quantity" name="input_quantity" type="hidden" value="{{ $inputText }}">
            <span id="input-unit" class="w-12 text-sm text-stone-500">{{ $source?->unit }}</span>
        </div>
        <p data-error-for="input_quantity" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="output_quantity_display" class="block text-sm font-medium text-stone-700">Hasil jadi</label>
        <div class="mt-1 flex items-center gap-2">
            <input id="output_quantity_display" type="text" inputmode="decimal" required autocomplete="off"
                data-thousand-input="output_quantity"
                value="{{ rtrim(rtrim(number_format((float) $processing->output_quantity, 3, ',', '.'), '0'), ',') }}"
                class="block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <input id="output_quantity" name="output_quantity" type="hidden" value="{{ $outputText }}">
            <span id="output-unit" class="w-12 text-sm text-stone-500">{{ $processing->ingredient->unit }}</span>
        </div>
        <p data-error-for="output_quantity" class="mt-1 text-sm text-red-600"></p>
    </div>

    <p id="processing-preview" data-source-cost="{{ $sourceCost }}" class="min-h-5 text-sm font-medium text-amber-900">
    </p>

    <div class="flex items-center gap-3">
        <button type="submit"
            class="rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-300 disabled:opacity-60">
            Simpan Perubahan
        </button>
        <a href="{{ route('processings.show', $processing) }}" class="text-sm text-stone-500 hover:underline">Batal</a>
    </div>
</form>

<x-script.processing.script_processing_form />