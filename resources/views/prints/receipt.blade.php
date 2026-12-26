@extends('prints.layout')
@use('App\Support\Money')
@section('title', 'وصل '.$payment->payment_number)
@section('content')
    @if($payment->status === \App\Enums\PaymentStatus::Cancelled)<div class="cancelled">دفعة ملغاة</div>@endif
    <div class="header" style="overflow:hidden">
        @if($tenant->logoUrl())<img src="{{ $tenant->logoUrl() }}" alt="" style="float:left;max-width:140px;max-height:64px;object-fit:contain">@endif
        <h1>{{ $tenant->name }} — وصل قبض</h1>
        <div class="meta">
            <span><strong>رقم الوصل:</strong> <bdi>{{ $payment->payment_number }}</bdi></span>
            <span><strong>التاريخ:</strong> <bdi>{{ $payment->paid_at->format('Y-m-d H:i') }}</bdi></span>
            <span><strong>العميل:</strong> {{ $payment->customer->name }}</span>
            <span><strong>الهاتف:</strong> <bdi>{{ $payment->customer->phone ?? '—' }}</bdi></span>
        </div>
    </div>

    <div class="total">استلمنا مبلغاً وقدره: <strong>{{ Money::format($payment->amount) }}</strong></div>

    <div class="meta">
        <span><strong>طريقة الدفع:</strong> {{ $payment->method->label() }}</span>
        <span>
            <strong>عن:</strong>
            @if($payment->contract)
                {{ $payment->kind === \App\Enums\PaymentKind::DownPayment ? 'مقدمة العقد' : 'أقساط العقد' }} <bdi>{{ $payment->contract->contract_number }}</bdi>
            @else
                الرصيد السابق
            @endif
        </span>
        @if($payment->reference)<span><strong>المرجع:</strong> {{ $payment->reference }}</span>@endif
        @if($balanceAfter !== null)<span><strong>رصيد العميل الكلي بعد الدفعة:</strong> {{ Money::format($balanceAfter) }}</span>@endif
    </div>

    @if($payment->allocations->isNotEmpty())
        <h2>الأقساط المسددة</h2>
        <table>
            <thead><tr><th>القسط</th><th>تاريخ الاستحقاق</th><th>المسدد من هذه الدفعة</th></tr></thead>
            <tbody>
                @foreach($payment->allocations as $allocation)
                    <tr><td>{{ $allocation->installment->number }}</td><td>{{ $allocation->installment->due_date->format('Y-m-d') }}</td><td>{{ Money::format($allocation->amount) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($payment->notes)<h2>ملاحظات</h2><p>{{ $payment->notes }}</p>@endif

    <div class="signatures"><div>توقيع المستلم</div><div>توقيع العميل</div></div>
@endsection
