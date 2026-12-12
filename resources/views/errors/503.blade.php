@extends('layout')
@section('title', 'Em manutenção')
@section('noindex', '1')
@section('content')
    <span class="selo">Erro 503</span>
    <h1>Em manutenção</h1>
    <p>{{ __('errors.503') }}</p>
@endsection
