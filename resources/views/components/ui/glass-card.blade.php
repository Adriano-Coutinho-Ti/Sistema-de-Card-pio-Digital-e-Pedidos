@props(['spotlight' => true])
<div data-ui="glass-card" @if ($spotlight) data-spotlight @endif {{ $attributes->class('glass p-6') }}>
    <div class="relative">{{ $slot }}</div>
</div>
