@php
    $statusClass = match ($status) {
        \App\Enums\InstallmentStatus::Paid => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        \App\Enums\InstallmentStatus::Overdue => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
        \App\Enums\InstallmentStatus::DueToday => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
        \App\Enums\InstallmentStatus::Partial => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200',
        \App\Enums\InstallmentStatus::Upcoming => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
    };
@endphp
<span class="tenant-badge {{ $statusClass }}">{{ $status->label() }}</span>
