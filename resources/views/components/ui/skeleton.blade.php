@props(['variant' => 'list', 'rows' => 4])
<div data-ui="skeleton-{{ $variant }}" role="status" aria-busy="true" {{ $attributes->class('motion-safe:animate-pulse') }}>
    <span class="sr-only">Carregando…</span>
    <div aria-hidden="true">
        @if ($variant === 'page')
            <div class="skeleton mb-4 h-8 w-2/3"></div>
            <div class="skeleton mb-2 h-4 w-full"></div>
            <div class="skeleton mb-6 h-4 w-5/6"></div>
            <div class="grid gap-4 md:grid-cols-[2fr_1fr]">
                <div class="skeleton h-40"></div>
                <div class="skeleton h-40"></div>
            </div>
        @elseif ($variant === 'table')
            @for ($row = 0; $row < $rows; $row++)
                <div class="flex gap-4 border-b border-line py-3">
                    <div class="skeleton h-4 flex-[2]"></div>
                    <div class="skeleton h-4 flex-1"></div>
                    <div class="skeleton h-4 w-16"></div>
                </div>
            @endfor
        @else
            @for ($row = 0; $row < $rows; $row++)
                <div class="mb-3 flex items-center gap-3">
                    <div class="skeleton size-12 shrink-0"></div>
                    <div class="flex-1">
                        <div class="skeleton mb-2 h-4 w-1/2"></div>
                        <div class="skeleton h-3 w-3/4"></div>
                    </div>
                </div>
            @endfor
        @endif
    </div>
</div>
