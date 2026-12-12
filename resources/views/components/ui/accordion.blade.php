@props(['items' => []])
{{-- <details> nativo: funciona com Tab, Enter e Space mesmo sem JavaScript. --}}
<div data-ui="accordion" {{ $attributes->class('divide-y divide-line rounded-2xl border border-line') }}>
    @foreach ($items as $item)
        <details class="group">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 rounded-2xl p-4 font-semibold [&::-webkit-details-marker]:hidden">
                {{ $item['title'] }}
                <svg aria-hidden="true" class="size-5 shrink-0 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 9l6 6 6-6" /></svg>
            </summary>
            <div class="px-4 pb-4 text-muted">{{ $item['content'] }}</div>
        </details>
    @endforeach
    {{ $slot }}
</div>
