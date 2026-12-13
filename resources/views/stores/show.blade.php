@extends('layouts.app')
@section('title', $store->name)

@section('content')
    @php
        $open = $store->isOpenNow();
        $hours = $store->hours()->get()->sortBy('day_of_week');
        $days = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
    @endphp
    <div class="mx-auto max-w-2xl py-6">
        @if ($store->banner_path)
            <img src="{{ asset('storage/'.$store->banner_path) }}" alt="" width="1200" height="400" fetchpriority="high" class="mb-4 aspect-[3/1] w-full rounded-2xl object-cover">
        @endif
        <div class="flex items-center gap-4">
            @if ($store->logo_path)
                <img src="{{ asset('storage/'.$store->logo_path) }}" alt="Logo de {{ $store->name }}" width="80" height="80" class="size-20 shrink-0 rounded-2xl border border-line object-cover">
            @endif
            <div class="min-w-0">
                <h1 class="text-3xl font-bold break-words sm:text-4xl">{{ $store->name }}</h1>
                @if ($store->slogan)<p class="break-words text-muted">{{ $store->slogan }}</p>@endif
            </div>
        </div>

        @if ($store->primary_color)
            <div aria-hidden="true" class="mt-4 h-1.5 rounded-full" style="background: {{ $store->primary_color }}"></div>
        @endif

        <p class="mt-4 inline-block rounded-full px-4 py-1 font-bold text-on-action {{ $open ? 'bg-secondary' : 'bg-danger' }}">{{ $open ? 'Aberta agora' : 'Fechada' }}</p>
        <p class="mt-3 text-muted">O cardápio desta loja estará disponível em breve.</p>

        @if ($hours->isNotEmpty())
            <section class="mt-6" aria-labelledby="horarios">
                <h2 id="horarios" class="mb-2 text-lg font-bold">Horários</h2>
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm tabular-nums">
                    @foreach ($hours as $hour)
                        <dt>{{ $days[$hour->day_of_week] }}</dt>
                        <dd class="text-muted">{{ collect($hour->shifts())->map(fn ($shift) => $shift[0].' às '.$shift[1])->join(' e ') ?: 'Fechada' }}</dd>
                    @endforeach
                </dl>
            </section>
        @endif

        @include('stores.partials.legal')
    </div>
@endsection
