@props(['model', 'live' => false])
{{-- A dinar amount: commas appear while typing, and the Livewire property receives digits only. --}}
<input type="text" inputmode="numeric" autocomplete="off"
    x-data="moneyInput($wire.entangle('{{ $model }}'), @js($live))"
    x-on:input="type()"
    x-on:input.debounce.400ms="send()"
    {{ $attributes->merge(['id' => $model, 'class' => 'tenant-input']) }}>
