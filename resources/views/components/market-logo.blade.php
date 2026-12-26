@props(['tenant'])
@if($tenant->logoUrl())
    <img src="{{ $tenant->logoUrl() }}" alt="شعار {{ $tenant->name }}" {{ $attributes->class('shrink-0 rounded-xl bg-white object-contain') }}>
@else
    {{ $slot }}
@endif
