<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Replaces the old default texts only. A text changed from the admin panel is left as it is. */
return new class extends Migration
{
    private const TEXTS = [
        'company_name' => ['نظام إدارة الديون', 'نظام إدارة الأقساط'],
        'landing_hero_title' => ['نظام إدارة الديون والائتمان للأسواق', 'نظام إدارة الأقساط للأسواق'],
        'landing_hero_subtitle' => [
            'منصة SaaS عربية متكاملة لتسجيل مشتريات العملاء بالأجل، متابعة الأرصدة، وإدارة المدفوعات — لكل سوق حساب مستقل وآمن.',
            'منصة SaaS عربية متكاملة لعقود البيع بالأقساط، متابعة مواعيد الاستحقاق، وإدارة المدفوعات — لكل سوق حساب مستقل وآمن.',
        ],
        'landing_about_content' => [
            'صُمّم خصيصاً للأسواق والمتاجر العراقية التي تبيع بالأجل. يمكّنك من إنشاء حسابات للعملاء، تسجيل مشترياتهم، متابعة الديون، وطباعة كشوف الحساب — مع بوابة للعميل يراجع فيها رصيده بنفسه.',
            'صُمّم خصيصاً للأسواق والمتاجر العراقية التي تبيع بالأقساط. يمكّنك من إنشاء حسابات للعملاء، تنظيم عقودهم، متابعة الأقساط المستحقة والمتأخرة، وطباعة العقود والوصولات وكشوف الحساب — مع بوابة للعميل يراجع فيها أقساطه بنفسه.',
        ],
        'landing_features' => [
            '[{"title":"إدارة العملاء والديون","description":"سجّل كل عميل برقم هاتفه، افتح كشف حسابه، وأضف مشترياته بالأجل ومدفوعاته بسهولة."},{"title":"عزل تام بين الأسواق","description":"كل سوق له بياناته المستقلة — عملاء، ديون، وتقارير — بدون تداخل."},{"title":"بوابة العميل","description":"العميل يدخل برقم هاتفه ويرى رصيده وكشف حسابه في أي وقت."},{"title":"تقارير وطباعة","description":"كشف حساب جاهز للطباعة، وتقارير الديون والتحصيلات."}]',
            '[{"title":"إدارة العملاء والأقساط","description":"سجّل كل عميل برقم هاتفه، أنشئ عقد الأقساط، وسجّل دفعاته بسهولة."},{"title":"عزل تام بين الأسواق","description":"كل سوق له بياناته المستقلة — عملاء، عقود، وتقارير — بدون تداخل."},{"title":"بوابة العميل","description":"العميل يدخل برقم هاتفه ويرى عقوده وأقساطه وكشف حسابه في أي وقت."},{"title":"تقارير وطباعة","description":"عقود ووصولات وكشوف حساب جاهزة للطباعة، وتقارير المستحقات والمتأخرات والتحصيلات."}]',
        ],
    ];

    public function up(): void
    {
        foreach (self::TEXTS as $key => [$old, $new]) {
            $this->replace($key, $old, $new);
        }
    }

    public function down(): void
    {
        foreach (self::TEXTS as $key => [$old, $new]) {
            $this->replace($key, $new, $old);
        }
    }

    private function replace(string $key, string $from, string $to): void
    {
        $current = DB::table('settings')->where('key', $key)->value('value');

        // Compared here and not in SQL, where MySQL would ignore vowel marks and letter case.
        if ($current !== null && $this->normalize($current) === $this->normalize($from)) {
            DB::table('settings')->where('key', $key)->update(['value' => $to, 'updated_at' => now()]);
        }
    }

    /** Saving the settings page rewrites the features JSON with other escaping but the same content. */
    private function normalize(string $value): mixed
    {
        return str_starts_with($value, '[') ? json_decode($value, true) : $value;
    }
};
