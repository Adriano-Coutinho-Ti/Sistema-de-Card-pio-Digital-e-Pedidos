@props(['subject', 'id' => null, 'items' => [
    ['label' => 'Editar', 'action' => 'editar'],
    ['label' => 'Duplicar', 'action' => 'duplicar'],
    ['label' => 'Ativar ou pausar', 'action' => 'alternar'],
    ['label' => 'Excluir', 'action' => 'excluir', 'danger' => true, 'confirm' => true],
]])
<div data-ui="kebab" {{ $attributes->class('relative inline-block text-left') }}
    x-data="kebab({{ Illuminate\Support\Js::from($id) }})" x-on:click.outside="open = false">
    <button type="button" x-ref="trigger" aria-haspopup="menu" aria-expanded="false" x-bind:aria-expanded="open.toString()"
        class="inline-flex size-11 items-center justify-center rounded-xl border border-line"
        x-on:click="open ? close() : show()" x-on:keydown.down.prevent="show()" x-on:keydown.up.prevent="show(true)">
        <span class="sr-only">Ações de {{ $subject }}</span>
        <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="12" cy="19" r="2" /></svg>
    </button>
    <div x-ref="menu" role="menu" aria-label="Ações de {{ $subject }}" x-show="open" x-cloak
        class="absolute right-0 z-30 mt-1 w-48 rounded-xl border border-line bg-panel py-1 shadow-lg"
        x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)"
        x-on:keydown.home.prevent="items()[0].focus()" x-on:keydown.end.prevent="items().at(-1).focus()"
        x-on:keydown.escape.prevent.stop="close()" x-on:keydown.tab="close(false)">
        @foreach ($items as $item)
            <button type="button" role="menuitem" tabindex="-1" x-on:click="run({{ Illuminate\Support\Js::from($item['action']) }}, {{ Illuminate\Support\Js::from(($item['confirm'] ?? false) ? $item['question'] ?? 'Excluir '.$subject.'? Essa ação não pode ser desfeita.' : null) }})"
                @class(['block w-full px-4 py-2 text-left hover:bg-glass', 'border-l-4 border-danger font-semibold' => $item['danger'] ?? false])>
                {{ $item['label'] }}
            </button>
        @endforeach
    </div>
</div>
