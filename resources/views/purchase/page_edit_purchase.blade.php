@extends('layouts.layout_app')

@section('title', 'Ubah Pembelian')

@section('content')
<a href="{{ route('purchases.show', $purchase) }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke
    detail pembelian</a>

<h1 class="mt-3 text-2xl font-bold text-stone-900">Ubah Pembelian</h1>
<p class="mb-5 text-sm text-stone-500">{{ $purchase->trx_purchase_code }} &middot; {{ $purchase->ingredient->name }}</p>

<div class="max-w-xl">
    <x-alert.common.alert_ajax_message />
    <x-form.purchase.form_edit_purchase :purchase="$purchase" :today="$today" />
</div>

<x-script.common.script_ajax_form />
@endsection