@extends('layout')
@section('title', 'Sessão expirada')
@section('noindex', '1')
@section('content')
    <span class="selo">Erro 419</span>
    <h1>Sua sessão expirou</h1>
    <p>{{ __('errors.419') }}</p>
@endsection
