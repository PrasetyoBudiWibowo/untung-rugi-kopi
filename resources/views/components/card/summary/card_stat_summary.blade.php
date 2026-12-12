@props(['label', 'value', 'tone' => 'stone'])

@php
$toneClass = match ($tone) {
'red' => 'text-red-700',
'amber' => 'text-amber-700',
'green' => 'text-green-700',
default => 'text-stone-900',
};
@endphp

<div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200">
    <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">{{ $label }}</p>
    <p class="mt-1 text-3xl font-bold {{ $toneClass }}">{{ $value }}</p>
</div>