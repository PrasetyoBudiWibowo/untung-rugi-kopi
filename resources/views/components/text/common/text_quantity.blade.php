@props(['value' => null])

@if ($value === null)
-
@else
{{ rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',') }}
@endif