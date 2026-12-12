@props(['items' => []])
<nav data-ui="breadcrumb" aria-label="Breadcrumb" {{ $attributes->class('text-sm') }}>
    <ol class="flex flex-wrap items-center gap-2 text-muted">
        @foreach ($items as $item)
            <li class="flex items-center gap-2">
                @if ($loop->last)
                    <span aria-current="page" class="font-semibold text-text">{{ $item['label'] }}</span>
                @else
                    <a href="{{ $item['url'] ?? '#' }}" class="rounded text-link underline underline-offset-4">{{ $item['label'] }}</a>
                    <span aria-hidden="true">/</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
