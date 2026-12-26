<?php

namespace Tests\Feature;

use App\Livewire\Tenant\Settings;
use App\Models\Tenant;
use App\Models\User;
use App\Services\UserAccountService;
use App\Support\TenantManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TenantSettingsTest extends TestCase
{
    private Tenant $market;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        // TestCase guarantees an in-memory database: every test starts empty and nothing is ever dropped.
        $this->artisan('migrate');
        $this->withoutVite();
        Storage::fake('public');

        $this->market = Tenant::create(['name' => 'سوق قديم', 'slug' => 'market-a', 'status' => 'active', 'phone' => '07700000001']);
        $this->owner = app(UserAccountService::class)->createMarketOwner($this->market, ['name' => 'مالك', 'phone' => '07700000001'], 'owner-pass', false);
        $this->actingAs($this->owner);
        app(TenantManager::class)->set($this->market);
    }

    public function test_owner_edits_the_market_details_but_not_the_login_phone(): void
    {
        $this->get('/app/market-a/settings')->assertOk()->assertSee(['سوق قديم', '07700000001', 'الإعدادات']);

        $this->page()->set('name', 'سوق جديد')->set('owner_name', 'علي')->set('email', 'a@example.com')->set('address', 'بغداد')
            ->call('save')->assertHasNoErrors()->assertRedirect(route('tenant.settings', ['tenant' => 'market-a']));

        $market = $this->market->fresh();
        $this->assertSame(['سوق جديد', 'علي', 'a@example.com', 'بغداد', 'market-a', '07700000001'], [$market->name, $market->owner_name, $market->email, $market->address, $market->slug, $market->phone]);
        $this->assertSame(['علي', '07700000001'], [$this->owner->fresh()->name, $this->owner->fresh()->phone]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'tenant.settings.updated', 'user_id' => $this->owner->id]);

        $this->page()->set('name', '')->set('email', 'x')->call('save')->assertHasErrors(['name', 'email']);
    }

    public function test_logo_is_shown_replaced_and_removed(): void
    {
        $this->page()->set('logo', UploadedFile::fake()->image('a.png'))->call('save')->assertHasNoErrors();
        $first = $this->market->fresh()->logo;
        Storage::disk('public')->assertExists($first);
        $this->get('/app/market-a/dashboard')->assertSee('storage/'.$first);

        $this->page()->set('logo', UploadedFile::fake()->image('b.jpg'))->call('save')->assertHasNoErrors();
        $second = $this->market->fresh()->logo;
        Storage::disk('public')->assertMissing($first)->assertExists($second);

        // Saving the text alone keeps the logo.
        $this->page()->call('save')->assertHasNoErrors();
        $this->assertSame($second, $this->market->fresh()->logo);

        $this->page()->call('removeLogo');
        $this->assertNull($this->market->fresh()->logo);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_logo_must_be_a_small_picture(): void
    {
        foreach ([
            UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>'),
            UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->image('big.png')->size(3000),
        ] as $file) {
            $this->page()->set('logo', $file)->assertHasErrors('logo')->assertSet('logo', null);
        }
        $this->assertNull($this->market->fresh()->logo);
    }

    public function test_changing_the_password_needs_the_current_one(): void
    {
        $change = fn (string $current, string $new, string $again) => $this->page()
            ->set('current_password', $current)->set('password', $new)->set('password_confirmation', $again)->call('changePassword');

        $change('wrong', 'new-password', 'new-password')->assertHasErrors('current_password');
        $change('owner-pass', 'new-password', 'other')->assertHasErrors('password');
        $this->assertTrue(Hash::check('owner-pass', $this->owner->fresh()->password));

        $change('owner-pass', 'new-password', 'new-password')->assertHasNoErrors()->assertSet('password', '');
        $this->assertTrue(Hash::check('new-password', $this->owner->fresh()->password));
    }

    public function test_another_market_is_closed(): void
    {
        $other = Tenant::create(['name' => 'B', 'slug' => 'market-b', 'status' => 'active']);

        $this->get('/app/market-b/settings')->assertForbidden();
        Livewire::test(Settings::class, ['tenant' => $other])->assertForbidden();
    }

    private function page()
    {
        return Livewire::test(Settings::class, ['tenant' => $this->market->fresh()]);
    }
}
