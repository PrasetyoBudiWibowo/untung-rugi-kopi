@extends('layouts.layout_guest')

@section('title', 'Masuk')

@section('content')
<x-alert.common.alert_flash_message />

<x-form.auth.form_login />
@endsection