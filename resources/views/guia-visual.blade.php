@extends($layout)
@section('title', 'Guia visual')
@section('noindex', '1')

@section('content')
    <x-ui.breadcrumb class="mb-6" :items="[['label' => 'Início', 'url' => '/'], ['label' => 'Guia visual']]" />

    {{-- Destaque assimétrico --}}
    <section id="destaque" class="grid gap-6 md:grid-cols-[2fr_1fr]">
        <div class="py-6">
            <h1 class="mb-4 text-3xl font-bold sm:text-5xl">Corte em 30% o tempo de anotar pedidos em 14 dias</h1>
            <p class="mb-6 max-w-xl text-muted">Guia dos componentes da interface. Os números desta página são demonstrativos.</p>
            <div class="flex flex-wrap gap-3">
                <x-ui.button x-data x-on:click="window.notify('success', 'Cardápio salvo com 12 itens.')">Salvar cardápio</x-ui.button>
                <x-ui.button variant="secondary" x-data x-on:click="window.notify('updated', 'Preço atualizado para R$ 42,00.')">Atualizar preço</x-ui.button>
                <x-ui.button variant="danger" x-data x-on:click="window.notify('deleted', 'Item removido do cardápio.')">Excluir item</x-ui.button>
                <x-ui.button variant="ghost" x-data x-on:click="window.notify('error', 'Não foi possível salvar. Tente novamente.')">Simular erro</x-ui.button>
                <x-ui.button variant="ghost" href="?{{ $panel ? 'tema=claro&' : '' }}flash=1">Aviso vindo do servidor</x-ui.button>
            </div>
        </div>
        <x-ui.glass-card>
            <h2 class="mb-2 text-xl font-bold">Receba o primeiro pedido online em 1 dia</h2>
            <p class="mb-4 text-muted">Cartão de vidro com desfoque e foco de luz que segue o cursor.</p>
            <a class="rounded text-link underline underline-offset-4" href="{{ $panel ? '/guia-visual' : '/guia-visual?tema=claro' }}">Ver no tema {{ $panel ? 'escuro' : 'claro' }}</a>
        </x-ui.glass-card>
    </section>

    {{-- Lista horizontal --}}
    <section id="produtos" class="mt-16" data-reveal>
        <h2 class="mb-4 text-2xl font-bold">Venda 20% mais combos em 30 dias</h2>
        <ul class="divide-y divide-line rounded-2xl border border-line">
            @foreach (['Combo família' => 'R$ 79,90', 'Pizza grande' => 'R$ 54,00'] as $name => $price)
                <li class="flex items-center justify-between gap-4 p-4">
                    <div>
                        <p class="font-semibold">{{ $name }}</p>
                        <p class="text-sm text-muted tabular-nums">{{ $price }}</p>
                    </div>
                    <x-ui.kebab-menu :subject="$name" :id="$loop->iteration" />
                </li>
            @endforeach
        </ul>
        <div x-data x-on:kebab-action.window="window.notify($event.detail.action === 'excluir' ? 'deleted' : 'updated', 'Ação de demonstração: ' + $event.detail.action + '.')"></div>
    </section>

    {{-- Dois blocos --}}
    <section id="servicos" class="mt-16 grid items-start gap-6 md:grid-cols-2" data-reveal>
        <x-ui.glass-card>
            <h2 class="mb-4 text-xl font-bold">Organize a entrega do dia em 5 minutos</h2>
            <x-ui.dropdown name="bairro" label="Bairro de entrega" :options="['centro' => 'Centro', 'jardim' => 'Jardim América', 'vila' => 'Vila Nova']" selected="centro" />
        </x-ui.glass-card>
        <x-ui.glass-card :spotlight="false">
            <h2 class="mb-4 text-xl font-bold">Tire 80% das dúvidas do cliente em 1 minuto</h2>
            <x-ui.accordion :items="[
                ['title' => 'Qual o prazo de entrega?', 'content' => 'Em média 40 minutos, conforme o bairro.'],
                ['title' => 'Quais formas de pagamento?', 'content' => 'Pix e cartão.'],
            ]" />
        </x-ui.glass-card>
    </section>

    {{-- Bento de 4 blocos --}}
    <section id="carregamento" class="mt-16" data-reveal>
        <h2 class="mb-4 text-2xl font-bold">Mostre a tela em menos de 1 segundo</h2>
        <div class="grid gap-4 md:grid-cols-4">
            <div class="rounded-2xl border border-line p-4 md:col-span-3"><x-ui.skeleton variant="page" /></div>
            <div class="rounded-2xl border border-line p-4"><x-ui.skeleton variant="list" :rows="3" /></div>
            <div class="rounded-2xl border border-line p-4 md:col-span-4"><x-ui.skeleton variant="table" :rows="3" /></div>
        </div>
    </section>
@endsection
