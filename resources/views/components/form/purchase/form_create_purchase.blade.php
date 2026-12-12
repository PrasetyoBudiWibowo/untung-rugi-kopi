@props(['rawIngredients', 'today'])

@php
$inputClass = 'mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700
focus:outline-none focus:ring-2 focus:ring-amber-200';
@endphp

<form method="POST" action="{{ route('purchases.store') }}" data-ajax-form
    class="space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
    @csrf
    <x-form.common.form_token_field />

    <div>
        <label for="purchased_at" class="block text-sm font-medium text-stone-700">Tanggal pembelian</label>
        <input id="purchased_at" name="purchased_at" type="date" required value="{{ $today }}" max="{{ $today }}"
            class="{{ $inputClass }}">
        <p data-error-for="purchased_at" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="master_ingredient_code" class="block text-sm font-medium text-stone-700">Bahan</label>
        <select id="master_ingredient_code" name="master_ingredient_code" required autofocus class="{{ $inputClass }}">
            <option value="">Pilih bahan</option>
            @foreach ($rawIngredients as $raw)
            <option value="{{ $raw->master_ingredient_code }}" data-unit="{{ $raw->unit }}">
                {{ $raw->name }} ({{ $raw->ingredient_code }}, {{ $raw->unit }})
            </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-stone-500">Hanya bahan mentah yang aktif. Bahan olahan diisi lewat layar Pengolahan.
        </p>
        <p data-error-for="master_ingredient_code" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="quantity_display" class="block text-sm font-medium text-stone-700">Jumlah dibeli</label>
        <div class="mt-1 flex items-center gap-2">
            <input id="quantity_display" type="text" inputmode="decimal" required autocomplete="off"
                data-thousand-input="quantity" data-allow-decimal placeholder="Contoh: 1.000"
                class="block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <input id="quantity" name="quantity" type="hidden">
            <span id="quantity-unit" class="w-12 text-sm text-stone-500"></span>
        </div>
        <p class="mt-1 text-xs text-stone-500">Pakai koma untuk desimal, misalnya 1,5.</p>
        <p data-error-for="quantity" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="total_price_display" class="block text-sm font-medium text-stone-700">Total harga</label>
        <div class="mt-1 flex items-center gap-2">
            <span class="text-sm text-stone-500">Rp</span>
            <input id="total_price_display" type="text" inputmode="numeric" required autocomplete="off"
                data-thousand-input="total_price" placeholder="Contoh: 200.000"
                class="block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <input id="total_price" name="total_price" type="hidden">
        </div>
        <p class="mt-1 text-xs text-stone-500">Total yang dibayar untuk seluruh jumlah di atas, angka bulat rupiah.</p>
        <p data-error-for="total_price" class="mt-1 text-sm text-red-600"></p>
    </div>

    <p id="price-preview" class="min-h-5 text-sm font-medium text-amber-900"></p>

    <div class="flex items-center gap-3">
        <button type="submit"
            class="rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-300 disabled:opacity-60">
            Simpan
        </button>
        <a href="{{ route('purchases.index') }}" class="text-sm text-stone-500 hover:underline">Batal</a>
    </div>
</form>

<x-script.purchase.script_purchase_form />