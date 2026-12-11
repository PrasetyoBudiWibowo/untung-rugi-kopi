@extends('layouts.layout_app')

@section('title', 'Beranda')

@section('content')
<h1 class="text-2xl font-bold text-stone-900">Selamat datang, {{ auth()->user()->name }}</h1>
<p class="mt-2 text-stone-600">
    Di sini Anda akan mengatur bahan, mencatat pembelian, menyusun resep menu,
    dan melihat menu mana yang untung atau rugi.
</p>
@endsection