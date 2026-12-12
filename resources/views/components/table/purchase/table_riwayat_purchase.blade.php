@props(['riwayat'])

@php
$actionLabels = [
'created' => 'Dicatat',
'updated' => 'Diubah',
'cancelled' => 'Dibatalkan',
];

$fieldLabels = [
'purchased_at' => 'Tanggal',
'quantity' => 'Jumlah',
'total_price' => 'Total harga',
'status' => 'Status',
];

$formatValue = function (string $field, mixed $value): string {
if ($value === null || $value === '') {
return '-';
}

return match ($field) {
'quantity' => rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ','),
'total_price' => 'Rp ' . number_format((float) $value, 0, ',', '.'),
'status' => $value === 'cancelled' ? 'Dibatalkan' : 'Aktif',
default => (string) $value,
};
};
@endphp

<div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
    <table class="min-w-full divide-y divide-stone-200 text-sm">
        <thead class="bg-stone-50 text-left text-xs font-semibold uppercase tracking-wide text-stone-500">
            <tr>
                <th class="px-4 py-3">Waktu</th>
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
                <td class="whitespace-nowrap px-4 py-3 font-medium">{{ $actionLabels[$row->action] ?? $row->action }}
                </td>
                <td class="whitespace-nowrap px-4 py-3">{{ $row->user_name ?? 'Sistem' }}</td>
                <td class="px-4 py-3">
                    @if ($row->changes)
                    @foreach ($row->changes as $field => $change)
                    <div>
                        {{ $fieldLabels[$field] ?? $field }}:
                        <span class="text-stone-500">{{ $formatValue($field, $change['old'] ?? null) }}</span>
                        &rarr;
                        <span class="font-medium">{{ $formatValue($field, $change['new'] ?? null) }}</span>
                    </div>
                    @endforeach
                    @else
                    {{ $row->ingredient_name }} &middot;
                    {{ $formatValue('quantity', $row->quantity) }} {{ $row->ingredient_unit }} &middot;
                    {{ $formatValue('total_price', $row->total_price) }}
                    @endif

                    @if ($row->action === 'cancelled' && $row->cancel_reason)
                    <div class="mt-1 text-stone-600">Alasan: {{ $row->cancel_reason }}</div>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="px-4 py-8 text-center text-stone-500">Belum ada riwayat.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>