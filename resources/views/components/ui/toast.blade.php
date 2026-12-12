@php
    $initial = collect(['success', 'updated', 'deleted', 'error'])
        ->filter(fn (string $type) => is_string(session($type)))
        ->map(fn (string $type) => ['type' => $type, 'message' => session($type)])
        ->values()
        ->all();
@endphp
<div data-ui="toast" class="pointer-events-none fixed top-4 right-4 z-50 flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2"
    role="status" aria-live="polite" x-data="toasts({{ Illuminate\Support\Js::from($initial) }})" x-on:notify.window="add($event.detail)">
    <template x-for="item in items" x-bind:key="item.id">
        <div class="pointer-events-auto flex items-start gap-3 rounded-xl border border-l-4 border-line bg-panel p-4 shadow-lg"
            x-bind:class="{ 'border-l-secondary': item.type === 'success' || item.type === 'updated', 'border-l-accent': item.type === 'deleted', 'border-l-danger': item.type === 'error' }"
            x-bind:role="item.type === 'error' ? 'alert' : null"
            x-on:mouseenter="pause(item.id)" x-on:mouseleave="resume(item.id, item.type)"
            x-on:focusin="pause(item.id)" x-on:focusout="resume(item.id, item.type)">
            <div class="min-w-0 flex-1">
                <p class="font-semibold" x-text="item.title"></p>
                <p class="text-sm break-words text-muted" x-text="item.message"></p>
            </div>
            <button type="button" class="rounded-lg px-2 py-1 text-muted hover:text-text" x-on:click="remove(item.id)">
                <span class="sr-only">Fechar aviso</span>
                <svg aria-hidden="true" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18" /></svg>
            </button>
        </div>
    </template>
</div>
