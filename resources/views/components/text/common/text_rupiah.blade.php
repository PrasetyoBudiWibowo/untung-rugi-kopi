@props(['value' => null, 'decimals' => 0])

@if ($value === null)
-
@else
Rp&nbsp;{{ number_format((float) $value, $decimals, ',', '.') }}
@endif