<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <input type="search" wire:model.live.debounce.300ms="search" class="tenant-input max-w-sm" placeholder="بحث...">
        <a href="{{ route('tenant.products.create', $tenant) }}" class="tenant-btn-primary">+ إضافة منتج</a>
    </div>
    <div class="tenant-card overflow-hidden !p-0">
        <table class="tenant-table">
            <thead><tr><th>المنتج</th><th>SKU</th><th>السعر</th><th>المخزون</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td class="font-semibold">{{ $product->name }}</td>
                        <td>{{ $product->sku ?? '—' }}</td>
                        <td>{{ number_format((float) $product->price, 2) }} ر.س</td>
                        <td>{{ number_format((float) $product->stock, 0) }} {{ $product->unit }}</td>
                        <td><span class="tenant-badge {{ $product->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">{{ $product->is_active ? 'نشط' : 'موقوف' }}</span></td>
                        <td><a href="{{ route('tenant.products.edit', [$tenant, $product]) }}" class="text-brand-500 text-xs hover:underline">تعديل</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-12 text-center text-gray-400">لا توجد منتجات</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($products->hasPages())<div class="border-t px-4 py-3">{{ $products->links() }}</div>@endif
    </div>
</div>
