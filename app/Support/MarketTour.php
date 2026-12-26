<?php

namespace App\Support;

use App\Models\Tenant;
use App\Models\User;

/** The guided tour offered to the market's owner and employees on their first visit. */
class MarketTour
{
    /** @return list<array{url: string, target: string, title: string, text: string}> */
    public static function steps(User $user, Tenant $tenant): array
    {
        $steps = [
            ['tenant.dashboard', 'summary', 'لوحة التحكم', 'هنا ملخص سوقك: المستحق اليوم، والمتأخر، وما حصّلته. اضغط على أي مربع لترى تفاصيله.'],
            ['tenant.customers.index', 'add-customer', 'الخطوة الأولى: أضف العميل', 'كل عملائك في هذه الصفحة. لإضافة عميل اضغط «إضافة عميل جديد».'],
            ['tenant.customers.create', 'customer-form', 'بيانات العميل', 'اكتب الاسم ورقم الهاتف وكلمة مرور مؤقتة ثم احفظ. أعطِ العميل الرقم وكلمة المرور ليدخل ويرى أقساطه بنفسه.'],
            ['tenant.contracts.index', 'add-contract', 'الخطوة الثانية: أنشئ العقد', 'كل عقود الأقساط هنا. لإنشاء عقد اضغط «عقد أقساط جديد».'],
            ['tenant.contracts.create', 'contract-items', 'المواد المباعة', 'بعد اختيار العميل اكتب المادة وسعرها، ثم اضغط «إضافة مادة». يمكنك إضافة أكثر من مادة.'],
            ['tenant.contracts.create', 'contract-plan', 'شروط التقسيط', 'اكتب المقدمة ومبلغ القسط، والنظام يحسب عدد الأشهر. أو حدد عدد الأقساط، والنظام يحسب المبلغ.'],
            ['tenant.contracts.create', 'contract-save', 'راجع واحفظ', 'يظهر هنا جدول الأقساط بالتواريخ والمبالغ. إذا كان صحيحاً اضغط «حفظ العقد»، ثم يمكنك طباعته.'],
            ['tenant.installments.index', 'due-tabs', 'من عليه قسط؟', 'اعرف من عليه قسط اليوم ومن تأخر. زر واتساب بجانب الاسم يفتح رسالة تذكير جاهزة.'],
            ['tenant.payments.index', 'add-payment', 'الخطوة الثالثة: سجّل الدفعة', 'عندما يدفع العميل اضغط «تسجيل دفعة»، واختر العميل والعقد واكتب المبلغ. بعدها اطبع له الوصل.'],
        ];

        if (! $user->isEmployee()) {
            $steps = [
                ...$steps,
                ['tenant.reports.index', 'reports', 'التقارير', 'تقارير المستحقات والمتأخرات والتحصيل، ويمكنك تنزيلها PDF أو Excel.'],
                ['tenant.employees', 'add-employee', 'الموظفون', 'أضف موظفاً ليسجل العقود والدفعات بحسابه. لا يستطيع إلغاء عقد أو رؤية التقارير.'],
                ['tenant.settings', 'settings', 'إعدادات السوق', 'أضف شعار سوقك وعدّل بياناته. يظهر الشعار في العقود والوصولات وعند عملائك.'],
            ];
        }

        return array_map(fn (array $step): array => [
            'url' => route($step[0], ['tenant' => $tenant]),
            'target' => $step[1],
            'title' => $step[2],
            'text' => $step[3],
        ], $steps);
    }
}
