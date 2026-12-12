@extends('layout')
@section('title', 'Erro')
@section('noindex', '1')
@section('content')
    <span class="selo">Erro 500</span>
    <h1>Algo deu errado</h1>
    <p>{{ __('errors.500') }}</p>
@endsection
