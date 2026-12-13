@extends('layouts.panel')
@section('title', 'Editar função')
@section('task', 'T006')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[['label' => 'Painel', 'url' => '/painel'], ['label' => 'Equipe', 'url' => '/painel/'.$store->slug.'/equipe'], ['label' => 'Editar função']]" />
@endsection

@section('content')
    <h1 class="mb-4 text-2xl font-bold break-words sm:text-3xl">{{ $member->user->name }}</h1>
    <form method="post" action="/painel/{{ $store->slug }}/equipe/{{ $member->id }}" class="max-w-md space-y-3">
        @csrf
        @method('PATCH')
        <div>
            <label for="function" class="mb-1 block text-sm font-semibold">Função</label>
            <select id="function" name="function" class="field" required>
                @foreach (\App\Models\StoreUser::FUNCTIONS as $value => $label)
                    <option value="{{ $value }}" @selected(old('function', $member->functionKey()) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <x-ui.button type="submit">Salvar função</x-ui.button>
    </form>
@endsection
