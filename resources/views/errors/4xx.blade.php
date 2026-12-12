@extends('layout')
@section('title', 'Erro')
@section('noindex', '1')
@section('content')
    <span class="selo">Erro</span>
    <h1>Não foi possível abrir a página</h1>
    <p>{{ __('errors.500') }}</p>
@endsection
