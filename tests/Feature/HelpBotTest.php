<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SettingService;
use App\Services\UserAccountService;
use App\Support\HelpBot;
use Tests\TestCase;

class HelpBotTest extends TestCase
{
    private const AUDIENCES = [HelpBot::VISITOR, HelpBot::LOGIN, HelpBot::OWNER, HelpBot::EMPLOYEE, HelpBot::CUSTOMER];

    private Tenant $market;

    private User $owner;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        // TestCase guarantees an in-memory database: every test starts empty and nothing is ever dropped.
        $this->artisan('migrate');
        $this->withoutVite();

        $accounts = app(UserAccountService::class);
        $this->market = Tenant::create(['name' => 'A', 'slug' => 'market-a', 'status' => 'active']);
        $this->owner = $accounts->createMarketOwner($this->market, ['name' => 'O', 'phone' => '07700000001'], 'owner-pass', false);
        $profile = Customer::create(['tenant_id' => $this->market->id, 'name' => 'C', 'phone' => '07700000009', 'status' => 'active']);
        $this->customer = $accounts->createCustomerUser($profile, 'customer-pass', false);
    }

    public function test_every_question_has_an_answer_and_is_asked_once(): void
    {
        foreach (self::AUDIENCES as $audience) {
            $questions = $this->questions($audience);
            $this->assertGreaterThanOrEqual(8, $questions->count());
            $this->assertTrue($questions->every(fn (array $item) => $item['q'] !== '' && $item['a'] !== ''));
            $this->assertSame([], $questions->pluck('q')->duplicates()->all(), $audience);
        }
    }

    public function test_every_link_opens_for_the_person_who_sees_it(): void
    {
        app(UserAccountService::class)->createEmployee($this->market, 'E', '07700000002');
        $employee = User::query()->where('phone', '07700000002')->sole();
        $employee->update(['must_change_password' => false]);

        foreach ([HelpBot::OWNER => $this->owner, HelpBot::EMPLOYEE => $employee, HelpBot::CUSTOMER => $this->customer] as $audience => $user) {
            $this->actingAs($user);
            $urls = $this->questions($audience, $this->market)->pluck('link.url')->filter()->unique();
            $this->assertNotEmpty($urls);
            $urls->each(fn (string $url) => $this->get($url)->assertOk());
        }
    }

    public function test_guests_get_no_links_into_a_market_and_sections_exist_on_the_landing_page(): void
    {
        $this->assertEmpty($this->questions(HelpBot::CUSTOMER, $this->market)->pluck('link')->filter());

        $landing = $this->get('/welcome')->assertOk();
        $this->questions(HelpBot::VISITOR)->pluck('link.url')->filter()->unique()->each(
            fn (string $url) => str_starts_with($url, '#') ? $landing->assertSee('id="'.substr($url, 1).'"', false) : $this->get($url)->assertOk()
        );
    }

    public function test_employee_is_not_shown_the_owners_answers(): void
    {
        $questions = $this->questions(HelpBot::EMPLOYEE)->pluck('q');

        $this->assertContains('كيف أسجل دفعة؟', $questions);
        $this->assertNotContains('كيف ألغي عقداً؟', $questions);
        $this->assertNotContains('كيف أضيف موظفاً؟', $questions);
    }

    public function test_the_window_is_on_every_page_and_only_platform_clients_see_the_platform_number(): void
    {
        app(SettingService::class)->set('landing_subscription_phone', '07712345678');

        foreach (['/welcome', '/app/login', '/app/market-a/login'] as $url) {
            $this->get($url)->assertOk()->assertSee('data-help-bot', false)->assertSee('wa.me/9647712345678', false);
        }
        foreach (['/portal/login', '/portal/market-a/login'] as $url) {
            $this->get($url)->assertOk()->assertSee('data-help-bot', false)->assertDontSee('لم تجد سؤالك؟');
        }

        $this->actingAs($this->owner)->get('/app/market-a/dashboard')->assertSee('data-help-bot', false)->assertSee('لم تجد سؤالك؟');
        $this->actingAs($this->customer)->get('/portal/market-a/dashboard')->assertSee('data-help-bot', false)->assertDontSee('لم تجد سؤالك؟');
    }

    public function test_forgot_password_page_says_who_to_contact_and_promises_no_message(): void
    {
        app(SettingService::class)->set('landing_subscription_phone', '07712345678');

        $this->get('/app/market-a/login')->assertSee('/app/market-a/forgot-password');
        $this->get('/app/market-a/forgot-password')->assertOk()
            ->assertSee(['راسلنا عبر واتساب', '07712345678', 'اطلب من صاحب السوق'])
            ->assertSee('https://wa.me/9647712345678?text='.rawurlencode('مرحباً، أنا مالك سوق «A»'), false)
            ->assertDontSee(['إرسال الرابط', 'ستصلك رسالة']);

        // A number WhatsApp cannot open still shows for calling.
        app(SettingService::class)->set('landing_subscription_phone', '6789');
        $this->get('/app/market-a/forgot-password')->assertOk()->assertSee('6789')->assertDontSee('راسلنا عبر واتساب</a>', false);
    }

    public function test_the_platform_name_from_the_settings_shows_everywhere(): void
    {
        $this->assertSame('قستوفا', app(SettingService::class)->platformName());

        app(SettingService::class)->set('company_name', 'اسم جديد');

        foreach (['/welcome', '/app/login', '/portal/login', '/admin/login', '/app/market-a/login', '/portal/market-a/login'] as $url) {
            $this->get($url)->assertOk()->assertSee('اسم جديد');
        }
        $this->actingAs($this->owner)->get(route('tenant.dashboard', $this->market))->assertOk()->assertSee('اسم جديد');
        $this->assertStringContainsString('اسم جديد', urldecode(HelpBot::contactUrl(HelpBot::VISITOR)));
    }

    public function test_every_page_shows_the_platform_logo(): void
    {
        foreach (['/welcome', '/app/login', '/portal/login', '/admin/login', '/app/market-a/login'] as $url) {
            $this->get($url)->assertOk()->assertSee('images/qistova.svg')->assertDontSee('₡');
        }
        foreach (['images/qistova.svg', 'images/qistova-180.png', 'favicon.ico'] as $file) {
            $this->assertGreaterThan(0, filesize(public_path($file)));
        }
    }

    private function questions(string $audience, ?Tenant $tenant = null)
    {
        return collect(HelpBot::topics($audience, $tenant))->flatMap(fn (array $topic) => $topic['questions']);
    }
}
