@php
    $statusClass = match ($status) {
        \App\Enums\ContractStatus::Active => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200',
        \App\Enums\ContractStatus::Completed => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        \App\Enums\ContractStatus::Cancelled => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
    };
@endphp
<span class="tenant-badge {{ $statusClass }}">{{ $status->label() }}</span>
