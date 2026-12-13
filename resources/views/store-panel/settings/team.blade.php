@extends('layouts.panel')
@section('title', 'Equipe')
@section('task', 'T006')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[['label' => 'Painel', 'url' => '/painel'], ['label' => 'Equipe']]" />
@endsection

@section('content')
    @php $base = '/painel/'.$store->slug.'/equipe'; @endphp
    <h1 class="mb-4 text-2xl font-bold sm:text-3xl">Equipe</h1>

    @if ($temporary = session('temporary_password'))
        <div class="mb-4 rounded-xl border-2 border-secondary bg-panel p-4" role="alert">
            <p class="font-bold">Anote agora: esta senha não será mostrada de novo.</p>
            <p class="mt-1 break-all">Acesso: {{ $temporary['email'] }}</p>
            <p class="break-all">Senha temporária: <code class="font-bold select-all">{{ $temporary['password'] }}</code></p>
            <p class="mt-1 text-sm text-muted">No primeiro acesso a pessoa cria a própria senha.</p>
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-[2fr_1fr] lg:items-start">
        <section aria-label="Colaboradores" x-data="teamList({{ $members === null ? 'true' : 'false' }}, {{ Illuminate\Support\Js::from($base) }})" x-on:kebab-action="act($event.detail)">
            <div x-show="loading" @unless ($members === null) style="display: none" @endunless>
                <x-ui.skeleton variant="table" :rows="3" />
            </div>
            <div x-ref="results" x-show="! loading" aria-live="polite">
                @if ($members !== null)
                    @include('store-panel.settings.partials.team-table')
                @endif
            </div>
            <noscript><p><a class="text-link underline" href="{{ $base }}?sem_js=1">Mostrar a lista sem JavaScript</a></p></noscript>
            <form method="post" x-ref="accessForm" hidden>@csrf @method('PATCH')<input type="hidden" name="active"></form>
            <form method="post" x-ref="passwordForm" hidden>@csrf</form>
        </section>

        <x-ui.glass-card>
            <h2 class="mb-3 text-lg font-bold">Cadastrar pessoa</h2>
            <form method="post" action="{{ $base }}" class="space-y-3">
                @csrf
                <x-ui.field name="name" label="Nome" maxlength="120" autocomplete="off" required />
                <x-ui.field name="email" label="E-mail de acesso" type="email" autocomplete="off" spellcheck="false" required />
                <div>
                    <label for="function" class="mb-1 block text-sm font-semibold">Função</label>
                    <select id="function" name="function" class="field" required>
                        @foreach (\App\Models\StoreUser::FUNCTIONS as $value => $label)
                            <option value="{{ $value }}" @selected(old('function') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('function')<p class="mt-1 border-l-4 border-danger pl-2 text-sm font-semibold">{{ $message }}</p>@enderror
                </div>
                <p class="text-sm text-muted">O sistema cria uma senha temporária para você entregar à pessoa.</p>
                <x-ui.button type="submit" class="w-full">Cadastrar na equipe</x-ui.button>
            </form>
        </x-ui.glass-card>
    </div>
@endsection
