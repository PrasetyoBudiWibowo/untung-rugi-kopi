@props(['state'])

@if ($state === 'loss')
<span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700">Rugi</span>
@elseif ($state === 'incomplete')
<span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">Data belum
    lengkap</span>
@else
<span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Untung</span>
@endif