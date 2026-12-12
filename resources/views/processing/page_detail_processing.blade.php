@extends('layouts.layout_app')

@section('title', 'Pengolahan ' . $processing->trx_processing_batch_code)

@section('content')
@php
$source = $processing->ingredient->sourceIngredient;
@endphp

<a href="{{ route('processings.index') }}" class="text-sm text-amber-800 hover:underline">&larr; Kembali ke daftar
    pengolahan</a>

<div class="mt-3 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">{{ $processing->ingredient->name }}</h1>
        <p class="mt-1 flex items-center gap-2 text-sm text-stone-500">
            <span>{{ $processing->trx_processing_batch_code }} &middot;
                {{ $processing->processed_at->translatedFormat('d M Y') }}</span>
            <x-badge.processing.badge_processing_status :status="$processing->status" />
        </p>
    </div>

    @if ($processing->status === 'active')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('processings.edit', $processing) }}"
            class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-50">
            Ubah
        </a>
        <button type="button" id="cancel-dialog-open"
            class="rounded-md border border-red-300 bg-white px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
            Batalkan
        </button>
    </div>
    @endif
</div>

<div class="mt-4">
    <x-alert.common.alert_ajax_message />
</div>

<div class="mt-5 grid gap-5 lg:grid-cols-2">
    <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">Informasi</h2>
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Bahan olahan</dt>
                <dd class="font-medium">
                    <a href="{{ route('ingredients.show', $processing->ingredient) }}"
                        class="text-amber-800 hover:underline">
                        {{ $processing->ingredient->name }}
                    </a>
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Bahan sumber</dt>
                <dd class="font-medium">
                    @if ($source)
                    <a href="{{ route('ingredients.show', $source) }}" class="text-amber-800 hover:underline">
                        {{ $source->name }}
                    </a>
                    @else
                    -
                    @endif
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Tanggal pengolahan</dt>
                <dd class="font-medium">{{ $processing->processed_at->translatedFormat('d M Y') }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Bahan masuk</dt>
                <dd class="font-medium">
                    <x-text.common.text_quantity :value="$processing->input_quantity" /> {{ $source?->unit }}
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Hasil jadi</dt>
                <dd class="font-medium">
                    <x-text.common.text_quantity :value="$processing->output_quantity" />
                    {{ $processing->ingredient->unit }}
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Dicatat</dt>
                <dd class="text-right">
                    {{ $processing->createdBy?->name ?? 'Sistem' }}<br>
                    <span
                        class="text-xs text-stone-500">{{ $processing->created_at->translatedFormat('d M Y, H:i') }}</span>
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Terakhir diubah</dt>
                <dd class="text-right">
                    {{ $processing->updatedBy?->name ?? 'Sistem' }}<br>
                    <span
                        class="text-xs text-stone-500">{{ $processing->updated_at->translatedFormat('d M Y, H:i') }}</span>
                </dd>
            </div>
        </dl>
    </section>

    <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">Pengaruh ke modal</h2>

        @if ($cost['unit_cost'] !== null)
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Harga {{ $source->name }} saat ini</dt>
                <dd class="font-medium">
                    <x-text.common.text_rupiah :value="$cost['source_cost']" :decimals="2" />
                    <span class="text-stone-400">/ {{ $source->unit }}</span>
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Modal bahan yang diolah</dt>
                <dd class="font-medium">
                    <x-text.common.text_rupiah :value="$cost['total_cost']" />
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Modal per {{ $processing->ingredient->unit }} hasil jadi</dt>
                <dd class="font-medium">
                    <x-text.common.text_rupiah :value="$cost['unit_cost']" :decimals="2" />
                    <span class="text-stone-400">/ {{ $processing->ingredient->unit }}</span>
                </dd>
            </div>
        </dl>
        @else
        <p class="mt-3 text-sm text-amber-800">{{ $cost['reason'] }}</p>
        @endif

        @if ($processing->status === 'cancelled')
        <p class="mt-4 text-sm text-stone-600">
            Pengolahan ini sudah dibatalkan, jadi <span class="font-semibold">tidak dihitung</span> dalam modal.
        </p>
        <dl class="mt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-stone-500">Dibatalkan oleh</dt>
                <dd class="text-right">
                    {{ $processing->cancelledBy?->name ?? 'Sistem' }}<br>
                    <span
                        class="text-xs text-stone-500">{{ $processing->cancelled_at->translatedFormat('d M Y, H:i') }}</span>
                </dd>
            </div>
            <div>
                <dt class="text-stone-500">Alasan</dt>
                <dd class="mt-1 rounded-md bg-stone-50 px-3 py-2">{{ $processing->cancel_reason }}</dd>
            </div>
        </dl>
        @elseif ($isLatest)
        <p class="mt-4 text-sm text-green-800">
            Ini pengolahan <span class="font-semibold">terbaru</span> untuk {{ $processing->ingredient->name }}.
            Angka di atas dipakai untuk menghitung modal menu.
        </p>
        @else
        <p class="mt-4 text-sm text-stone-600">
            Sudah ada pengolahan yang lebih baru untuk {{ $processing->ingredient->name }},
            jadi catatan ini tidak memengaruhi modal saat ini.
        </p>
        @endif
    </section>
</div>

<h2 class="mt-8 text-lg font-semibold text-stone-900">Riwayat perubahan</h2>
<div class="mt-3">
    <x-table.processing.table_riwayat_processing :riwayat="$riwayat" />
</div>

@if ($processing->status === 'active')
<x-modal.processing.modal_cancel_processing :processing="$processing" />
@endif

<x-script.common.script_ajax_form />
@endsection