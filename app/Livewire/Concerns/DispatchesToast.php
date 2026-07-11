<?php

namespace App\Livewire\Concerns;

trait DispatchesToast
{
    protected function toast(string $message, string $type = 'success'): void
    {
        $this->js(sprintf(
            'window.showToast(%s, %s)',
            json_encode($type, JSON_UNESCAPED_UNICODE),
            json_encode($message, JSON_UNESCAPED_UNICODE)
        ));
    }

    protected function toastError(string $message): void
    {
        $this->toast($message, 'error');
    }

    protected function toastRedirect(string $message, string $type = 'success'): void
    {
        session()->flash('toast', [
            'type' => $type,
            'message' => $message,
        ]);
    }
}
