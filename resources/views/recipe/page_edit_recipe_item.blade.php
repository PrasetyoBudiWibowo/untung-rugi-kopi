@extends('layouts.layout_app')

@section('title', 'Ubah Jumlah Bahan Resep')

@section('content')
<a href="{{ route('menus.show', $recipeItem->master_menu_code) }}" class="text-sm text-amber-800 hover:underline">&larr;
    Kembali ke detail menu</a>

<h1 class="mt-3 text-2xl font-bold text-stone-900">Ubah Jumlah Bahan</h1>
<p class="mb-5 text-sm text-stone-500">{{ $recipeItem->menu->name }} &middot; {{ $recipeItem->ingredient->name }}</p>

<div class="max-w-xl">
    <x-alert.common.alert_ajax_message />
    <x-form.recipe.form_edit_recipe_item :recipe-item="$recipeItem" />
</div>

<x-script.common.script_ajax_form />
<x-script.common.script_thousand_input />
@endsection