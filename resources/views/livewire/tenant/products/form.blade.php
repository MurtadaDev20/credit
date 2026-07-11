<div class="mx-auto max-w-2xl">
    <form wire:submit="save" class="tenant-card space-y-5">
        <div><label class="tenant-label">اسم المنتج *</label><input wire:model="name" class="tenant-input">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div><label class="tenant-label">SKU</label><input wire:model="sku" class="tenant-input"></div>
            <div><label class="tenant-label">الوحدة</label><input wire:model="unit" class="tenant-input"></div>
        </div>
        <div class="grid gap-5 sm:grid-cols-3">
            <div><label class="tenant-label">السعر</label><input type="number" wire:model="price" class="tenant-input" step="0.01"></div>
            <div><label class="tenant-label">التكلفة</label><input type="number" wire:model="cost" class="tenant-input" step="0.01"></div>
            <div><label class="tenant-label">المخزون</label><input type="number" wire:model="stock" class="tenant-input" step="0.01"></div>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="is_active" class="rounded text-brand-500"> نشط</label>
        <div class="flex gap-3"><button type="submit" class="tenant-btn-primary">حفظ</button><a href="{{ route('tenant.products.index', $tenant) }}" class="tenant-btn-outline">إلغاء</a></div>
    </form>
</div>
