<?php

namespace App\Filament\Admin\Pages;

use App\Services\SettingService;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class GlobalSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string $view = 'filament.admin.pages.global-settings';

    protected static ?string $navigationGroup = 'إدارة المنصة';

    protected static ?string $navigationLabel = 'إعدادات المنصة والصفحة الرئيسية';

    protected static ?string $title = 'إعدادات المنصة والصفحة الرئيسية';

    protected static ?int $navigationSort = 10;

    public ?array $data = [];

    public function mount(SettingService $settings): void
    {
        $features = json_decode((string) $settings->get('landing_features', '[]'), true);

        $this->form->fill([
            'company_name' => $settings->get('company_name'),
            'support_phone' => $settings->get('support_phone'),
            'notification_message' => $settings->get('notification_message'),
            'default_notification_days' => $settings->get('default_notification_days'),
            'landing_hero_title' => $settings->get('landing_hero_title'),
            'landing_hero_subtitle' => $settings->get('landing_hero_subtitle'),
            'landing_about_title' => $settings->get('landing_about_title'),
            'landing_about_content' => $settings->get('landing_about_content'),
            'landing_owner_name' => $settings->get('landing_owner_name'),
            'landing_subscription_phone' => $settings->get('landing_subscription_phone'),
            'landing_subscription_note' => $settings->get('landing_subscription_note'),
            'landing_features' => is_array($features) && $features !== []
                ? $features
                : $settings->defaultFeatures(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('settings_tabs')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('platform')
                            ->label('إعدادات المنصة')
                            ->schema([
                                Forms\Components\Section::make('بيانات الشركة والتنبيهات')
                                    ->schema([
                                        Forms\Components\TextInput::make('company_name')
                                            ->label('اسم الشركة / المنصة')
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('support_phone')
                                            ->label('هاتف الدعم الفني')
                                            ->tel()
                                            ->required()
                                            ->maxLength(30),
                                        Forms\Components\Textarea::make('notification_message')
                                            ->label('رسالة تنبيه الاشتراك')
                                            ->helperText('استخدم {days} و {phone} كمتغيرات')
                                            ->rows(3)
                                            ->required(),
                                        Forms\Components\TextInput::make('default_notification_days')
                                            ->label('أيام التنبيه الافتراضية')
                                            ->numeric()
                                            ->minValue(1)
                                            ->maxValue(90)
                                            ->required(),
                                    ])
                                    ->columns(2),
                            ]),
                        Forms\Components\Tabs\Tab::make('landing_hero')
                            ->label('الصفحة الرئيسية')
                            ->schema([
                                Forms\Components\Section::make('القسم العلوي (Hero)')
                                    ->schema([
                                        Forms\Components\TextInput::make('landing_hero_title')
                                            ->label('العنوان الرئيسي')
                                            ->required()
                                            ->maxLength(255)
                                            ->columnSpanFull(),
                                        Forms\Components\Textarea::make('landing_hero_subtitle')
                                            ->label('الوصف المختصر')
                                            ->rows(3)
                                            ->required()
                                            ->columnSpanFull(),
                                    ]),
                                Forms\Components\Section::make('عن النظام')
                                    ->schema([
                                        Forms\Components\TextInput::make('landing_about_title')
                                            ->label('عنوان قسم التفاصيل')
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\Textarea::make('landing_about_content')
                                            ->label('نص التفاصيل')
                                            ->rows(5)
                                            ->required()
                                            ->columnSpanFull(),
                                    ]),
                                Forms\Components\Section::make('مميزات النظام')
                                    ->description('تظهر في الصفحة الرئيسية كبطاقات')
                                    ->schema([
                                        Forms\Components\Repeater::make('landing_features')
                                            ->label('المميزات')
                                            ->schema([
                                                Forms\Components\TextInput::make('title')
                                                    ->label('العنوان')
                                                    ->required()
                                                    ->maxLength(120),
                                                Forms\Components\Textarea::make('description')
                                                    ->label('الوصف')
                                                    ->required()
                                                    ->rows(2),
                                            ])
                                            ->minItems(1)
                                            ->maxItems(8)
                                            ->defaultItems(4)
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Forms\Components\Tabs\Tab::make('subscription')
                            ->label('الاشتراك والتواصل')
                            ->schema([
                                Forms\Components\Section::make('بيانات الاشتراك')
                                    ->description('تظهر في قسم «للاشتراك» في الصفحة الرئيسية. خطط الأسعار تُعدّل من قائمة «الخطط».')
                                    ->schema([
                                        Forms\Components\TextInput::make('landing_owner_name')
                                            ->label('اسم صاحب الشركة / المسؤول')
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('landing_subscription_phone')
                                            ->label('رقم الهاتف للاشتراك')
                                            ->tel()
                                            ->required()
                                            ->maxLength(30)
                                            ->helperText('يظهر للزائر للتواصل والاشتراك'),
                                        Forms\Components\Textarea::make('landing_subscription_note')
                                            ->label('ملاحظة الاشتراك')
                                            ->rows(3)
                                            ->required()
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),
                    ])
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function save(SettingService $settings): void
    {
        $data = $this->form->getState();

        foreach ($data as $key => $value) {
            if ($key === 'landing_features') {
                $settings->set($key, json_encode(array_values($value), JSON_UNESCAPED_UNICODE));

                continue;
            }

            $settings->set($key, $value);
        }

        Notification::make()
            ->title('تم حفظ الإعدادات')
            ->success()
            ->send();
    }
}
