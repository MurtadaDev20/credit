<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InstallmentContract;
use App\Models\Setting;
use App\Services\SettingService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUsersSeeder;
use Illuminate\Database\Migrations\Migration;
use Tests\TestCase;

class InstallmentTextsAndDemoTest extends TestCase
{
    private const OLD_TITLE = 'نظام إدارة الديون والائتمان للأسواق';

    protected function setUp(): void
    {
        parent::setUp();

        // TestCase guarantees an in-memory database: every test starts empty and nothing is ever dropped.
        $this->artisan('migrate');
        $this->withoutVite();
    }

    public function test_old_default_texts_become_the_new_defaults_and_can_be_restored(): void
    {
        $settings = app(SettingService::class);
        $settings->seedDefaults();
        $new = Setting::query()->pluck('value', 'key')->all();

        $this->migration()->down();
        $this->assertSame(self::OLD_TITLE, $settings->get('landing_hero_title'));
        $this->assertStringContainsString('ديون', $settings->get('landing_features'));

        $this->migration()->up();
        $this->assertSame($new, Setting::query()->pluck('value', 'key')->all());
        $this->assertSame(SettingService::KEYS, array_intersect_key($new, SettingService::KEYS));
    }

    public function test_texts_edited_by_hand_are_left_alone(): void
    {
        Setting::set('company_name', 'نظام إدارة الديون - بغداد');
        Setting::set('landing_hero_title', self::OLD_TITLE);

        $this->migration()->up();

        $this->assertSame('نظام إدارة الديون - بغداد', Setting::get('company_name'));
        $this->assertSame(SettingService::KEYS['landing_hero_title'], Setting::get('landing_hero_title'));
        $this->assertNull(Setting::get('landing_about_content'));
    }

    public function test_features_saved_again_without_changes_are_still_updated(): void
    {
        app(SettingService::class)->seedDefaults();
        $this->migration()->down();
        Setting::set('landing_features', json_decode(Setting::get('landing_features'), true));

        $this->migration()->up();

        $this->assertSame(SettingService::KEYS['landing_features'], Setting::get('landing_features'));
        $this->assertCount(4, app(SettingService::class)->defaultFeatures());
    }

    public function test_landing_and_login_pages_no_longer_mention_debts(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['/welcome', '/app/login', '/portal/login', '/admin/login'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/ديون|مدين(?!ة)|بالأجل/u', $html, $page);
        }
    }

    public function test_demo_seeder_creates_one_contract_however_often_it_runs(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoUsersSeeder::class);
        $this->seed(DemoUsersSeeder::class);

        $contract = InstallmentContract::query()->sole();
        $customer = Customer::query()->findOrFail($contract->customer_id);
        $this->assertSame([1200000, 900000], [$contract->total_price, $contract->remaining()]);
        $this->assertSame(930000, $customer->balance);
        $this->assertSame($customer->calculatedBalance(), $customer->balance);
        $this->assertGreaterThanOrEqual(1, $customer->installments()->overdue()->count());
    }

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_26_000006_update_default_landing_texts_to_installments.php');
    }
}
