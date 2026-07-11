<?php

namespace App\Services;

use App\Models\Setting;

class SettingService
{
    public const KEYS = [
        'support_phone' => '07700000000',
        'company_name' => 'نظام إدارة الديون',
        'notification_message' => 'ستنتهي اشتراكك بعد {days} يوم. يرجى التواصل على {phone}',
        'default_notification_days' => '7',
        'landing_hero_title' => 'نظام إدارة الديون والائتمان للأسواق',
        'landing_hero_subtitle' => 'منصة SaaS عربية متكاملة لتسجيل مشتريات العملاء بالأجل، متابعة الأرصدة، وإدارة المدفوعات — لكل سوق حساب مستقل وآمن.',
        'landing_about_title' => 'لماذا نظامنا؟',
        'landing_about_content' => 'صُمّم خصيصاً للأسواق والمتاجر العراقية التي تبيع بالأجل. يمكّنك من إنشاء حسابات للعملاء، تسجيل مشترياتهم، متابعة الديون، وطباعة كشوف الحساب — مع بوابة للعميل يراجع فيها رصيده بنفسه.',
        'landing_owner_name' => 'مسؤول المبيعات',
        'landing_subscription_phone' => '07700000000',
        'landing_subscription_note' => 'للاشتراك أو تجربة النظام لسوقك، تواصل معنا مباشرة عبر الهاتف أو واتساب.',
        'landing_features' => '[{"title":"إدارة العملاء والديون","description":"سجّل كل عميل برقم هاتفه، افتح كشف حسابه، وأضف مشترياته بالأجل ومدفوعاته بسهولة."},{"title":"عزل تام بين الأسواق","description":"كل سوق له بياناته المستقلة — عملاء، ديون، وتقارير — بدون تداخل."},{"title":"بوابة العميل","description":"العميل يدخل برقم هاتفه ويرى رصيده وكشف حسابه في أي وقت."},{"title":"تقارير وطباعة","description":"كشف حساب جاهز للطباعة، وتقارير الديون والتحصيلات."}]',
    ];

    public function get(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default ?? (self::KEYS[$key] ?? null));
    }

    public function set(string $key, mixed $value): void
    {
        Setting::set($key, $value);
    }

    public function seedDefaults(): void
    {
        foreach (self::KEYS as $key => $value) {
            if (! Setting::query()->where('key', $key)->exists()) {
                Setting::set($key, $value);
            }
        }
    }

    public function subscriptionBannerMessage(int $daysRemaining): string
    {
        $template = $this->get('notification_message');
        $phone = $this->get('support_phone');

        return str_replace(['{days}', '{phone}'], [(string) $daysRemaining, $phone], $template);
    }

    public function subscriptionContactPhone(): string
    {
        return (string) ($this->get('landing_subscription_phone') ?: $this->get('support_phone'));
    }

    public function subscriptionExpiredMessage(): string
    {
        return 'انتهت صلاحية الاشتراك. راسلنا على '.$this->subscriptionContactPhone().' لتفعيل الاشتراك.';
    }

    public function tenantSuspendedMessage(): string
    {
        return 'تم إيقاف هذا السوق. تواصل مع الإدارة عبر الرقم '.$this->subscriptionContactPhone().'.';
    }

    public function landingData(): array
    {
        $features = json_decode((string) $this->get('landing_features', '[]'), true);

        return [
            'company_name' => (string) $this->get('company_name'),
            'hero_title' => (string) $this->get('landing_hero_title'),
            'hero_subtitle' => (string) $this->get('landing_hero_subtitle'),
            'about_title' => (string) $this->get('landing_about_title'),
            'about_content' => (string) $this->get('landing_about_content'),
            'owner_name' => (string) $this->get('landing_owner_name'),
            'subscription_phone' => (string) $this->get('landing_subscription_phone'),
            'subscription_note' => (string) $this->get('landing_subscription_note'),
            'support_phone' => (string) $this->get('support_phone'),
            'features' => is_array($features) ? $features : $this->defaultFeatures(),
        ];
    }

    /**
     * @return array<int, array{title: string, description: string}>
     */
    public function defaultFeatures(): array
    {
        return [
            [
                'title' => 'إدارة العملاء والديون',
                'description' => 'سجّل كل عميل برقم هاتفه، افتح كشف حسابه، وأضف مشترياته بالأجل ومدفوعاته بسهولة.',
            ],
            [
                'title' => 'عزل تام بين الأسواق',
                'description' => 'كل سوق له بياناته المستقلة — عملاء، ديون، وتقارير — بدون تداخل.',
            ],
            [
                'title' => 'بوابة العميل',
                'description' => 'العميل يدخل برقم هاتفه ويرى رصيده وكشف حسابه في أي وقت.',
            ],
            [
                'title' => 'تقارير وطباعة',
                'description' => 'كشف حساب جاهز للطباعة، وتقارير الديون والتحصيلات.',
            ],
        ];
    }
}
