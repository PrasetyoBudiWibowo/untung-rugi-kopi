@props(['riwayat'])

@php
$actionLabels = [
'created' => 'Ditambahkan',
'updated' => 'Jumlah diubah',
'activated' => 'Dipasang kembali',
'deactivated' => 'Dilepas',
];

$formatQuantity = fn (mixed $value): string => rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',');
@endphp

<div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
    <table class="min-w-full divide-y divide-stone-200 text-sm">
        <thead class="bg-stone-50 text-left text-xs font-semibold uppercase tracking-wide text-stone-500">
            <tr>
                <th class="px-4 py-3">Waktu</th>
                <th class="px-4 py-3">Bahan</th>
                <th class="px-4 py-3">Aksi</th>
                <th class="px-4 py-3">Oleh</th>
                <th class="px-4 py-3">Keterangan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @forelse ($riwayat as $row)
            <tr>
                <td class="whitespace-nowrap px-4 py-3 text-stone-600">
                    {{ $row->action_at->translatedFormat('d M Y, H:i') }}
                </td>
                <td class="px-4 py-3 font-medium">{{ $row->ingredient_name }}</td>
                <td class="whitespace-nowrap px-4 py-3">{{ $actionLabels[$row->action] ?? $row->action }}</td>
                <td class="whitespace-nowrap px-4 py-3">{{ $row->user_name ?? 'Sistem' }}</td>
                <td class="px-4 py-3">
                    @if ($row->action === 'updated' && isset($row->changes['quantity']))
                    Jumlah:
                    <span class="text-stone-500">{{ $formatQuantity($row->changes['quantity']['old']) }}</span>
                    &rarr;
                    <span class="font-medium">{{ $formatQuantity($row->changes['quantity']['new']) }}</span>
                    {{ $row->ingredient_unit }}
                    @else
                    {{ $formatQuantity($row->quantity) }} {{ $row->ingredient_unit }} per gelas
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="px-4 py-8 text-center text-stone-500">Belum ada riwayat.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>