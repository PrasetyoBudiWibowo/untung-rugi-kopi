@extends('layouts.layout_app')

@section('title', 'Ubah Pengolahan')

@section('content')
<a href="{{ route('processings.show', $processing) }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke
    detail pengolahan</a>

<h1 class="mt-3 text-2xl font-bold text-stone-900">Ubah Pengolahan</h1>
<p class="mb-5 text-sm text-stone-500">{{ $processing->trx_processing_batch_code }} &middot;
    {{ $processing->ingredient->name }}
</p>

<div class="max-w-xl">
    <x-alert.common.alert_ajax_message />
    <x-form.processing.form_edit_processing :processing="$processing" :source-cost="$sourceCost" :today="$today" />
</div>

<x-script.common.script_ajax_form />
@endsection