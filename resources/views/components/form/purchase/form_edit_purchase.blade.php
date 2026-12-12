@props(['purchase', 'today'])

@php
$inputClass = 'mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700
focus:outline-none focus:ring-2 focus:ring-amber-200';
$quantityText = rtrim(rtrim(number_format((float) $purchase->quantity, 3, ',', ''), '0'), ',');
$priceText = number_format((float) $purchase->total_price, 0, '', '');
@endphp

<form method="POST" action="{{ route('purchases.update', $purchase) }}" data-ajax-form
    class="space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
    @csrf
    @method('PUT')

    <div>
        <label class="block text-sm font-medium text-stone-700">Bahan</label>
        <p class="mt-1 rounded-md bg-stone-100 px-3 py-2 text-sm text-stone-700">
            {{ $purchase->ingredient->name }} ({{ $purchase->ingredient->ingredient_code }},
            {{ $purchase->ingredient->unit }})
        </p>
        <p class="mt-1 text-xs text-stone-500">Bahan tidak bisa diganti. Kalau salah memilih bahan, batalkan pembelian
            ini lalu catat ulang.</p>
    </div>

    <div>
        <label for="purchased_at" class="block text-sm font-medium text-stone-700">Tanggal pembelian</label>
        <input id="purchased_at" name="purchased_at" type="date" required autofocus
            value="{{ $purchase->purchased_at->format('Y-m-d') }}" max="{{ $today }}" class="{{ $inputClass }}">
        <p data-error-for="purchased_at" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="quantity_display" class="block text-sm font-medium text-stone-700">Jumlah dibeli</label>
        <div class="mt-1 flex items-center gap-2">
            <input id="quantity_display" type="text" inputmode="decimal" required autocomplete="off"
                data-thousand-input="quantity" data-allow-decimal
                value="{{ rtrim(rtrim(number_format((float) $purchase->quantity, 3, ',', '.'), '0'), ',') }}"
                class="block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <input id="quantity" name="quantity" type="hidden" value="{{ $quantityText }}">
            <span id="quantity-unit" class="w-12 text-sm text-stone-500">{{ $purchase->ingredient->unit }}</span>
        </div>
        <p class="mt-1 text-xs text-stone-500">Pakai koma untuk desimal, misalnya 1,5.</p>
        <p data-error-for="quantity" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="total_price_display" class="block text-sm font-medium text-stone-700">Total harga</label>
        <div class="mt-1 flex items-center gap-2">
            <span class="text-sm text-stone-500">Rp</span>
            <input id="total_price_display" type="text" inputmode="numeric" required autocomplete="off"
                data-thousand-input="total_price"
                value="{{ number_format((float) $purchase->total_price, 0, ',', '.') }}"
                class="block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <input id="total_price" name="total_price" type="hidden" value="{{ $priceText }}">
        </div>
        <p data-error-for="total_price" class="mt-1 text-sm text-red-600"></p>
    </div>

    <p id="price-preview" class="min-h-5 text-sm font-medium text-amber-900"></p>

    <div class="flex items-center gap-3">
        <button type="submit"
            class="rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-300 disabled:opacity-60">
            Simpan Perubahan
        </button>
        <a href="{{ route('purchases.show', $purchase) }}" class="text-sm text-stone-500 hover:underline">Batal</a>
    </div>
</form>

<x-script.purchase.script_purchase_form />