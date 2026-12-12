@extends('layout')
@section('title', 'Página não encontrada')
@section('noindex', '1')
@section('content')
    <span class="selo">Erro 404</span>
    <h1>Página não encontrada</h1>
    <p>{{ __('errors.404') }}</p>
@endsection
