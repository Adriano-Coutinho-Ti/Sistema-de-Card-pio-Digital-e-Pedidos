@props(['name', 'label', 'options' => [], 'selected' => null])
@php
    $list = collect($options)->map(fn ($text, $value) => ['value' => (string) $value, 'label' => $text])->values()->all();
    $id = 'dropdown-'.$name;
    $current = $selected === null ? null : (string) $selected;
@endphp
<div data-ui="dropdown" {{ $attributes->class('relative') }}
    x-data="dropdown({{ Illuminate\Support\Js::from($list) }}, {{ Illuminate\Support\Js::from($current) }})"
    x-on:click.outside="open = false">
    <span id="{{ $id }}-label" class="mb-1 block text-sm font-semibold">{{ $label }}</span>
    <button type="button" id="{{ $id }}-button" x-ref="trigger" aria-haspopup="listbox" aria-expanded="false"
        aria-labelledby="{{ $id }}-label {{ $id }}-button" x-bind:aria-expanded="open.toString()"
        class="flex min-h-11 w-full items-center justify-between gap-3 rounded-xl border border-line bg-panel px-4"
        x-on:click="open ? close() : show()" x-on:keydown.down.prevent="show()" x-on:keydown.up.prevent="show()">
        <span x-text="label">{{ $options[$selected] ?? 'Selecione' }}</span>
        <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 9l6 6 6-6" /></svg>
    </button>
    <ul x-ref="list" role="listbox" tabindex="-1" aria-labelledby="{{ $id }}-label" x-show="open" x-cloak
        x-bind:aria-activedescendant="'{{ $id }}-' + active"
        class="absolute z-30 mt-1 max-h-60 w-full overflow-auto rounded-xl border border-line bg-panel py-1 shadow-lg"
        x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)"
        x-on:keydown.home.prevent="active = 0" x-on:keydown.end.prevent="active = options.length - 1"
        x-on:keydown.enter.prevent="pick()" x-on:keydown.space.prevent="pick()"
        x-on:keydown.escape.prevent.stop="close()" x-on:keydown.tab="close(false)">
        @foreach ($list as $option)
            <li id="{{ $id }}-{{ $loop->index }}" role="option" class="cursor-pointer border-l-4 border-transparent px-3 py-2"
                x-bind:aria-selected="(value === options[{{ $loop->index }}].value).toString()"
                x-bind:class="{ 'border-l-accent! bg-glass': active === {{ $loop->index }}, 'font-semibold': value === options[{{ $loop->index }}].value }"
                x-on:mouseenter="active = {{ $loop->index }}" x-on:click="pick({{ $loop->index }})">{{ $option['label'] }}</li>
        @endforeach
    </ul>
    <input type="hidden" name="{{ $name }}" x-bind:value="value" value="{{ $selected }}">
</div>
