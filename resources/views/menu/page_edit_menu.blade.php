@extends('layouts.layout_app')

@section('title', 'Ubah Menu')

@section('content')
<a href="{{ route('menus.show', $menu) }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke detail
    menu</a>

<h1 class="mt-3 text-2xl font-bold text-stone-900">Ubah Menu</h1>
<p class="mb-5 text-sm text-stone-500">{{ $menu->name }} &middot; Perubahan harga jual tercatat di riwayat.</p>

<div class="max-w-xl">
    <x-alert.common.alert_ajax_message />
    <x-form.menu.form_edit_menu :menu="$menu" />
</div>

<x-script.common.script_ajax_form />
<x-script.common.script_uppercase_input />
<x-script.common.script_thousand_input />
@endsection