<div class="flex min-h-screen items-center justify-center p-4">
    <div class="tenant-card w-full max-w-md !p-8">
        <h1 class="mb-4 text-center text-xl font-bold text-brand-900">استعادة كلمة المرور</h1>
        @if(session('success'))<div class="mb-4 text-sm text-green-700">{{ session('success') }}</div>@endif
        <form wire:submit="send" class="space-y-4">
            <input type="text" wire:model="phone" class="tenant-input" placeholder="رقم الهاتف" dir="ltr">
            @error('phone')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            <button class="tenant-btn-primary w-full">إرسال الرابط</button>
        </form>
    </div>
</div>
