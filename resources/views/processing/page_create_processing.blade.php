@extends('layouts.layout_app')

@section('title', 'Catat Pengolahan')

@section('content')
<a href="{{ route('processings.index') }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke daftar
    pengolahan</a>

<h1 class="mt-3 text-2xl font-bold text-stone-900">Catat Pengolahan</h1>
<p class="mb-5 text-sm text-stone-500">Hasil jadi yang lebih sedikit dari bahan masuk otomatis menaikkan modal per
    satuan bahan olahan.</p>

<div class="max-w-xl">
    <x-alert.common.alert_ajax_message />
    <x-form.processing.form_create_processing :processed-ingredients="$processedIngredients"
        :source-costs="$sourceCosts" :today="$today" />
</div>

<x-script.common.script_ajax_form />
@endsection