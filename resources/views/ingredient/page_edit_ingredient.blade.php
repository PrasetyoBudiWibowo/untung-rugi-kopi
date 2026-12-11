@extends('layouts.layout_app')

@section('title', 'Ubah ' . $ingredient->name)

@section('content')
<a href="{{ route('ingredients.show', $ingredient) }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke
    detail bahan</a>

<h1 class="mt-3 text-2xl font-bold text-stone-900">Ubah Bahan</h1>
<p class="mb-5 text-sm text-stone-500">{{ $ingredient->name }} ({{ $ingredient->ingredient_code }})</p>

<div class="max-w-xl">
    <x-alert_ajax_message />
    <x-form_edit_ingredient :ingredient="$ingredient" :raw-ingredients="$rawIngredients" :locks="$locks" />
</div>

<x-script_ajax_form />
<x-script_uppercase_input />
@endsection