@props(['rows', 'target' => null])

@php
$columnCount = $target !== null ? 8 : 7;
@endphp

<div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
    <table class="min-w-full text-sm">
        <thead class="bg-stone-50 text-left text-xs font-semibold uppercase tracking-wide text-stone-500">
            <tr>
                <th class="px-4 py-3">Menu</th>
                <th class="px-4 py-3">Total modal</th>
                <th class="px-4 py-3">Harga jual</th>
                <th class="px-4 py-3">Untung / rugi</th>
                <th class="px-4 py-3">Persen</th>
                @if ($target !== null)
                <th class="px-4 py-3">Saran harga jual</th>
                @endif
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>

        @forelse ($rows as $row)
        @php
        $cost = $row['cost'];
        $rowClass = match ($row['state']) {
        'loss' => 'bg-red-50',
        'incomplete' => 'bg-amber-50',
        default => '',
        };
        $profitClass = $row['state'] === 'loss' ? 'text-red-700' : 'text-green-700';
        @endphp

        <tbody class="border-t border-stone-200">
            <tr class="{{ $rowClass }}">
                <td class="px-4 py-3">
                    <a href="{{ route('menus.show', $row['menu']) }}"
                        class="font-semibold text-stone-900 hover:underline">
                        {{ $row['menu']->name }}
                    </a>
                    <div class="font-mono text-xs text-stone-400">{{ $row['menu']->menu_code }}</div>
                </td>
                <td class="whitespace-nowrap px-4 py-3">
                    <x-text.common.text_rupiah :value="$cost['total_cost']" :decimals="2" />
                </td>
                <td class="whitespace-nowrap px-4 py-3">
                    <x-text.common.text_rupiah :value="$cost['selling_price']" />
                </td>
                <td class="whitespace-nowrap px-4 py-3 font-semibold {{ $profitClass }}">
                    <x-text.common.text_rupiah :value="$cost['profit']" :decimals="2" />
                </td>
                <td class="whitespace-nowrap px-4 py-3 font-semibold {{ $profitClass }}">
                    @if ($cost['profit_percent'] !== null)
                    {{ number_format((float) $cost['profit_percent'], 2, ',', '.') }}%
                    @else
                    -
                    @endif
                </td>
                @if ($target !== null)
                <td class="whitespace-nowrap px-4 py-3">
                    <x-text.common.text_rupiah :value="$row['suggested_price']" />
                </td>
                @endif
                <td class="px-4 py-3">
                    <x-badge.summary.badge_untung_rugi_status :state="$row['state']" />
                </td>
                <td class="whitespace-nowrap px-4 py-3 text-right">
                    <a href="{{ route('menus.show', $row['menu']) }}" class="text-amber-800 hover:underline">Detail</a>
                </td>
            </tr>
            <tr class="{{ $rowClass }}">
                <td colspan="{{ $columnCount }}" class="px-4 pb-3">
                    @if ($row['state'] === 'incomplete')
                    <ul class="list-inside list-disc text-xs text-amber-800">
                        @foreach ($cost['issues'] as $issue)
                        <li>{{ $issue }}</li>
                        @endforeach
                    </ul>
                    @endif

                    @if (count($cost['items']) > 0)
                    <details class="mt-1">
                        <summary class="cursor-pointer text-xs font-medium text-stone-600 hover:text-stone-900">
                            Lihat biaya per bahan
                        </summary>
                        <div class="mt-2">
                            <x-table.summary.table_rincian_bahan :items="$cost['items']" />
                        </div>
                    </details>
                    @endif
                </td>
            </tr>
        </tbody>
        @empty
        <tbody>
            <tr>
                <td colspan="{{ $columnCount }}" class="px-4 py-10 text-center text-stone-500">
                    Tidak ada menu yang cocok dengan pilihan ini.
                </td>
            </tr>
        </tbody>
        @endforelse
    </table>
</div>