@props(['riwayat'])

@php
$actionLabels = [
'created' => 'Dibuat',
'updated' => 'Diubah',
'activated' => 'Diaktifkan',
'deactivated' => 'Dinonaktifkan',
'deleted' => 'Dihapus',
];

$fieldLabels = [
'ingredient_code' => 'Kode',
'name' => 'Nama',
'unit' => 'Satuan',
'type' => 'Jenis',
'source_master_ingredient_code' => 'Bahan sumber',
'is_active' => 'Status',
];

$formatValue = function (string $field, mixed $value): string {
if ($value === null || $value === '') {
return '-';
}

return match ($field) {
'type' => $value === 'processed' ? 'Olahan' : 'Mentah',
'is_active' => $value ? 'Aktif' : 'Nonaktif',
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
                    {{ $row->action_at->translatedFormat('d M Y, H:i') }}</td>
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
                    {{ $row->ingredient_code }} &middot; {{ $row->name }} &middot; {{ $row->unit }}
                    &middot; {{ $row->type === 'processed' ? 'Olahan' : 'Mentah' }}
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