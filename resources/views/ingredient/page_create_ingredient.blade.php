@extends('layouts.layout_app')

@section('title', 'Tambah Bahan')

@section('content')
<a href="{{ route('ingredients.index') }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke daftar
    bahan</a>

<h1 class="mt-3 text-2xl font-bold text-stone-900">Tambah Bahan</h1>
<p class="mb-5 text-sm text-stone-500">Bahan mentah dibeli langsung. Bahan olahan dibuat dari bahan mentah, misalnya
    bubuk kopi dari biji kopi.</p>

<div class="max-w-xl">
    <x-alert.common.alert_ajax_message />
    <x-form.ingredient.form_create_ingredient :raw-ingredients="$rawIngredients" />
</div>

<x-script.common.script_ajax_form />
<x-script.common.script_uppercase_input />
@endsection