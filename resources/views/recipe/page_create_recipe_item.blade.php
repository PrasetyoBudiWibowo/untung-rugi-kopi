@extends('layouts.layout_app')

@section('title', 'Tambah Bahan ke Resep')

@section('content')
<a href="{{ route('menus.show', $menu) }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke detail
    menu</a>

<h1 class="mt-3 text-2xl font-bold text-stone-900">Tambah Bahan ke Resep</h1>
<p class="mb-5 text-sm text-stone-500">{{ $menu->name }} &middot; jumlah bahan untuk satu gelas.</p>

<div class="max-w-xl">
    <x-alert.common.alert_ajax_message />
    <x-form.recipe.form_create_recipe_item :menu="$menu" :ingredients="$ingredients" />
</div>

<x-script.common.script_ajax_form />
<x-script.common.script_thousand_input />
@endsection