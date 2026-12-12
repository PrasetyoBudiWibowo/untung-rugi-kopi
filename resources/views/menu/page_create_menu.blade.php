@extends('layouts.layout_app')

@section('title', 'Tambah Menu')

@section('content')
<a href="{{ route('menus.index') }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke daftar menu</a>

<h1 class="mt-3 text-2xl font-bold text-stone-900">Tambah Menu</h1>
<p class="mb-5 text-sm text-stone-500">Resep diisi setelah menu tersimpan.</p>

<div class="max-w-xl">
    <x-alert.common.alert_ajax_message />
    <x-form.menu.form_create_menu />
</div>

<x-script.common.script_ajax_form />
<x-script.common.script_uppercase_input />
<x-script.common.script_thousand_input />
@endsection