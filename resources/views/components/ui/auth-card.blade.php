@props(['title', 'subtitle' => null])
<div class="mx-auto max-w-md py-4 sm:py-10">
    <x-ui.glass-card :spotlight="false">
        <h1 class="mb-2 text-2xl font-bold sm:text-3xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mb-6 text-muted">{{ $subtitle }}</p>
        @endif
        {{ $slot }}
    </x-ui.glass-card>
</div>
