@props(['active'])

@if ($active)
<span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Aktif</span>
@else
<span class="inline-flex rounded-full bg-stone-200 px-2.5 py-0.5 text-xs font-medium text-stone-700">Nonaktif</span>
@endif