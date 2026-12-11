@props(['status'])

@php
    $classes = [
        'waiting_selection' => 'bg-yellow-100 text-yellow-800',
        'submitted' => 'bg-blue-100 text-blue-800',
        'editing' => 'bg-purple-100 text-purple-800',
        'done' => 'bg-green-100 text-green-800',
    ][$status->value] ?? 'bg-gray-100 text-gray-800';
@endphp

<span {{ $attributes->merge(['class' => 'inline-block whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium '.$classes]) }}>
    {{ $status->label() }}
</span>