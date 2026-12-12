@extends('layouts.panel')
@section('title', $title)

@section('breadcrumb')
    <x-ui.breadcrumb :items="[['label' => $store->name, 'url' => $home], ['label' => $title]]" />
@endsection

@section('content')
    <h1 class="mb-2 text-2xl font-bold sm:text-3xl">{{ $title }}</h1>
    <p class="text-muted">Loja: {{ $store->name }}. Esta área será construída nas próximas etapas.</p>
@endsection
