@props(['variant' => 'primary', 'href' => null, 'magnetic' => null, 'type' => 'button'])
@php
    $classes = 'btn btn-'.$variant;
    $pull = $magnetic ?? $variant === 'primary';
@endphp
@if ($href)
    <a href="{{ $href }}" data-ui="button" @if ($pull) data-magnetic @endif {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" data-ui="button" @if ($pull) data-magnetic @endif {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
