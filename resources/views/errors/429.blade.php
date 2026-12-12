@extends('layout')
@section('title', 'Muitas tentativas')
@section('noindex', '1')
@section('content')
    <span class="selo">Erro 429</span>
    <h1>Muitas tentativas</h1>
    <p>{{ __('errors.429') }}</p>
@endsection
