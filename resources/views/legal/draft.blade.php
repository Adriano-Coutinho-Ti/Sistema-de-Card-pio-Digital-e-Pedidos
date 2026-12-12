@extends('layouts.app')
@section('title', $title)
@section('noindex', '1')

@section('content')
    <div class="mx-auto max-w-xl py-10">
        <h1 class="mb-4 text-3xl font-bold">{{ $title }}</h1>
        <p class="text-muted">Documento em elaboração. O texto definitivo será publicado antes do lançamento.</p>
    </div>
@endsection
