@props(['recipeItems', 'cost'])

@php
$costByIngredient = collect($cost['items'])->keyBy('ingredient_code');
@endphp

<div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
    <table class="min-w-full divide-y divide-stone-200 text-sm">
        <thead class="bg-stone-50 text-left text-xs font-semibold uppercase tracking-wide text-stone-500">
            <tr>
                <th class="px-4 py-3">Bahan</th>
                <th class="px-4 py-3">Jumlah per gelas</th>
                <th class="px-4 py-3">Biaya per satuan</th>
                <th class="px-4 py-3">Biaya</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @forelse ($recipeItems as $item)
            @php $line = $costByIngredient->get($item->ingredient->ingredient_code); @endphp
            <tr class="{{ $item->is_active ? '' : 'text-stone-400' }}">
                <td class="px-4 py-3 font-medium">
                    {{ $item->ingredient->name }}
                    <span class="font-mono text-xs text-stone-400">{{ $item->ingredient->ingredient_code }}</span>
                </td>
                <td class="whitespace-nowrap px-4 py-3">
                    <x-text.common.text_quantity :value="$item->quantity" /> {{ $item->ingredient->unit }}
                </td>
                <td class="whitespace-nowrap px-4 py-3">
                    @if ($item->is_active && $line && $line['unit_cost'] !== null)
                    <x-text.common.text_rupiah :value="$line['unit_cost']" :decimals="2" />
                    @elseif ($item->is_active && $line && $line['issue'])
                    <span class="text-amber-700">{{ $line['issue'] }}</span>
                    @else
                    -
                    @endif
                </td>
                <td class="whitespace-nowrap px-4 py-3">
                    @if ($item->is_active && $line && $line['line_cost'] !== null)
                    <x-text.common.text_rupiah :value="$line['line_cost']" :decimals="2" />
                    @else
                    -
                    @endif
                </td>
                <td class="px-4 py-3">
                    @if ($item->is_active)
                    <span
                        class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Terpasang</span>
                    @else
                    <span
                        class="inline-flex rounded-full bg-stone-200 px-2.5 py-0.5 text-xs font-medium text-stone-700">Dilepas</span>
                    @endif
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-right">
                    @if ($item->is_active)
                    <a href="{{ route('recipe-items.edit', $item) }}" class="text-amber-800 hover:underline">Ubah</a>
                    <form method="POST" action="{{ route('recipe-items.deactivate', $item) }}" data-ajax-form
                        data-confirm="Lepas {{ $item->ingredient->name }} dari resep? Bahan tidak dihitung lagi dalam modal, riwayatnya tetap tersimpan."
                        class="ml-3 inline">
                        @csrf
                        <button type="submit" class="text-red-700 hover:underline disabled:opacity-60">Lepas</button>
                    </form>
                    @else
                    <form method="POST" action="{{ route('recipe-items.activate', $item) }}" data-ajax-form
                        class="inline">
                        @csrf
                        <button type="submit" class="text-green-800 hover:underline disabled:opacity-60">Pasang
                            kembali</button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-4 py-8 text-center text-stone-500">
                    Resep masih kosong. Klik "Tambah Bahan" untuk mengisi.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>