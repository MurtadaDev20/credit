@extends('prints.layout')
@use('App\Support\Money')
@section('title', 'عقد '.$contract->contract_number)
@section('content')
    @if($contract->status === \App\Enums\ContractStatus::Cancelled)<div class="cancelled">عقد ملغي</div>@endif
    <div class="header" style="overflow:hidden">
        @if($tenant->logoUrl())<img src="{{ $tenant->logoUrl() }}" alt="" style="float:left;max-width:140px;max-height:64px;object-fit:contain">@endif
        <h1>{{ $tenant->name }} — عقد أقساط</h1>
        <div class="meta">
            <span><strong>رقم العقد:</strong> <bdi>{{ $contract->contract_number }}</bdi></span>
            <span><strong>تاريخ العقد:</strong> <bdi>{{ $contract->contract_date->format('Y-m-d') }}</bdi></span>
            <span><strong>العميل:</strong> {{ $contract->customer->name }}</span>
            <span><strong>الهاتف:</strong> <bdi>{{ $contract->customer->phone ?? '—' }}</bdi></span>
            @if($contract->guarantor_name)
                <span><strong>الكفيل:</strong> {{ $contract->guarantor_name }}</span>
                <span><strong>هاتف الكفيل:</strong> <bdi>{{ $contract->guarantor_phone ?: '—' }}</bdi></span>
                @if($contract->guarantor_address)<span><strong>عنوان الكفيل:</strong> {{ $contract->guarantor_address }}</span>@endif
            @endif
        </div>
    </div>

    <h2>المواد</h2>
    <table>
        <thead><tr><th>المادة</th><th>الكمية</th><th>السعر</th><th>المجموع</th></tr></thead>
        <tbody>
            @foreach($contract->items as $item)
                <tr><td>{{ $item->description }}</td><td>{{ number_format($item->quantity) }}</td><td>{{ Money::format($item->unit_price) }}</td><td>{{ Money::format($item->total) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>المبالغ</h2>
    <div class="meta">
        <span><strong>السعر النقدي:</strong> {{ Money::format($contract->cash_price) }}</span>
        <span><strong>الزيادة:</strong> {{ Money::format($contract->markup_amount) }}</span>
        <span><strong>السعر الإجمالي:</strong> {{ Money::format($contract->total_price) }}</span>
        <span><strong>المقدمة:</strong> {{ Money::format($contract->down_payment) }}</span>
        <span><strong>المبلغ المقسط:</strong> {{ Money::format($contract->financed_amount) }}</span>
        <span><strong>الأقساط:</strong> {{ $contract->installments_count }} ({{ $contract->frequency->label() }})</span>
        <span><strong>المسدد من الأقساط:</strong> {{ Money::format($contract->installmentsPaid()) }}</span>
    </div>
    <div class="total">المبلغ المتبقي: <strong>{{ Money::format($contract->remaining()) }}</strong> <small>(لغاية <bdi>{{ now()->format('Y-m-d') }}</bdi>)</small></div>

    <h2>جدول الأقساط</h2>
    <table>
        <thead><tr><th>القسط</th><th>تاريخ الاستحقاق</th><th>المبلغ</th><th>المسدد</th><th>المتبقي</th></tr></thead>
        <tbody>
            @foreach($contract->installments as $installment)
                <tr><td>{{ $installment->number }}</td><td>{{ $installment->due_date->format('Y-m-d') }}</td><td>{{ Money::format($installment->amount) }}</td><td>{{ $installment->paid_amount > 0 ? Money::format($installment->paid_amount) : '' }}</td><td>{{ $contract->status === \App\Enums\ContractStatus::Cancelled ? '—' : Money::format($installment->remaining()) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    @if($contract->notes)<h2>ملاحظات</h2><p>{{ $contract->notes }}</p>@endif

    <div class="signatures">
        <div>توقيع البائع</div>
        <div>توقيع العميل</div>
        @if($contract->guarantor_name)<div>توقيع الكفيل</div>@endif
    </div>
@endsection
