@props(['items'])

<div class="overflow-x-auto rounded-md bg-white ring-1 ring-stone-200">
    <table class="min-w-full text-xs">
        <thead class="bg-stone-50 text-left font-semibold uppercase tracking-wide text-stone-500">
            <tr>
                <th class="px-3 py-2">Bahan</th>
                <th class="px-3 py-2">Jumlah per gelas</th>
                <th class="px-3 py-2">Biaya per satuan</th>
                <th class="px-3 py-2">Biaya</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @foreach ($items as $item)
            <tr>
                <td class="px-3 py-2 font-medium">{{ $item['ingredient_name'] }}</td>
                <td class="whitespace-nowrap px-3 py-2">
                    <x-text.common.text_quantity :value="$item['quantity']" /> {{ $item['unit'] }}
                </td>
                <td class="whitespace-nowrap px-3 py-2">
                    @if ($item['unit_cost'] !== null)
                    <x-text.common.text_rupiah :value="$item['unit_cost']" :decimals="2" />
                    <span class="text-stone-400">/ {{ $item['unit'] }}</span>
                    @else
                    <span class="text-amber-700">{{ $item['issue'] }}</span>
                    @endif
                </td>
                <td class="whitespace-nowrap px-3 py-2">
                    <x-text.common.text_rupiah :value="$item['line_cost']" :decimals="2" />
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>