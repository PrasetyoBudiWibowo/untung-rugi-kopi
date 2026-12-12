@props(['menu'])

@php
$inputClass = 'mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700
focus:outline-none focus:ring-2 focus:ring-amber-200';
$priceDigits = number_format((float) $menu->selling_price, 0, '', '');
@endphp

<form method="POST" action="{{ route('menus.update', $menu) }}" data-ajax-form
    class="space-y-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
    @csrf
    @method('PUT')

    <div>
        <label for="menu_code" class="block text-sm font-medium text-stone-700">Kode menu</label>
        <input id="menu_code" name="menu_code" type="text" maxlength="20" required autofocus data-uppercase
            value="{{ $menu->menu_code }}" class="{{ $inputClass }} uppercase">
        <p data-error-for="menu_code" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="name" class="block text-sm font-medium text-stone-700">Nama menu</label>
        <input id="name" name="name" type="text" maxlength="100" required data-uppercase value="{{ $menu->name }}"
            class="{{ $inputClass }} uppercase">
        <p data-error-for="name" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div>
        <label for="selling_price_display" class="block text-sm font-medium text-stone-700">Harga jual per gelas</label>
        <div class="mt-1 flex items-center gap-2">
            <span class="text-sm text-stone-500">Rp</span>
            <input id="selling_price_display" type="text" inputmode="numeric" required autocomplete="off"
                data-thousand-input="selling_price"
                value="{{ number_format((float) $menu->selling_price, 0, ',', '.') }}"
                class="block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200">
            <input id="selling_price" name="selling_price" type="hidden" value="{{ $priceDigits }}">
        </div>
        <p class="mt-1 text-xs text-stone-500">Angka bulat rupiah. Perubahan harga jual tercatat di riwayat.</p>
        <p data-error-for="selling_price" class="mt-1 text-sm text-red-600"></p>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit"
            class="rounded-md bg-amber-800 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-300 disabled:opacity-60">
            Simpan Perubahan
        </button>
        <a href="{{ route('menus.show', $menu) }}" class="text-sm text-stone-500 hover:underline">Batal</a>
    </div>
</form>