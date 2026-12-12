@extends('layout')
@section('title', 'Acesso negado')
@section('noindex', '1')
@section('content')
    <span class="selo">Erro 403</span>
    <h1>Acesso negado</h1>
    <p>{{ __('errors.403') }}</p>
@endsection
