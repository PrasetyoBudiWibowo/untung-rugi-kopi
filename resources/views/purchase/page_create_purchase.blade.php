@extends('layouts.layout_app')

@section('title', 'Catat Pembelian')

@section('content')
<a href="{{ route('purchases.index') }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke daftar
    pembelian</a>

<h1 class="mt-3 text-2xl font-bold text-stone-900">Catat Pembelian</h1>
<p class="mb-5 text-sm text-stone-500">Harga dari pembelian terbaru dipakai untuk menghitung modal per gelas.</p>

<div class="max-w-xl">
    <x-alert.common.alert_ajax_message />
    <x-form.purchase.form_create_purchase :raw-ingredients="$rawIngredients" :today="$today" />
</div>

<x-script.common.script_ajax_form />
@endsection