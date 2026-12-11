@extends('layouts.layout_guest')

@section('title', 'Masuk')

@section('content')
<x-alert_flash_message />

<x-form_login />
@endsection