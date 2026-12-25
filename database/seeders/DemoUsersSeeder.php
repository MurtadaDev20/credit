<?php

namespace Database\Seeders;

use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DebtLedgerService;
use App\Services\InstallmentPaymentService;
use App\Services\TenantService;
use App\Services\UserAccountService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Local test accounts, one set per section. Safe to run again: it only touches the
 * accounts below, resets their passwords, and never edits other markets.
 *
 *   php artisan db:seed --class=DemoUsersSeeder
 *
 * Section        Login page      Login                      Password
 * -------------  --------------  -------------------------  --------------
 * Admin          /admin/login    demo-admin@platform.test   Admin@12345
 * Market owner 1 /app/login      07800000001                Owner1@12345
 * Market owner 2 /app/login      07800000002                Owner2@12345
 * Customer       /portal/login   07800000011                Customer@12345   (market 1 only)
 * Customer       /portal/login   07800000012                Customer@12345   (both markets: shows the picker)
 */
class DemoUsersSeeder extends Seeder
{
    private const ADMIN = ['email' => 'demo-admin@platform.test', 'password' => 'Admin@12345'];

    private const CUSTOMER_PASSWORD = 'Customer@12345';

    private const MARKETS = [
        [
            'slug' => 'demo-market-1',
            'name' => 'سوق تجريبي 1',
            'owner' => ['name' => 'مالك تجريبي 1', 'phone' => '07800000001', 'password' => 'Owner1@12345'],
            'customers' => [
                ['name' => 'عميل تجريبي', 'phone' => '07800000011', 'purchase' => 50000, 'payment' => 20000],
                ['name' => 'عميل بسوقين', 'phone' => '07800000012', 'purchase' => 75000, 'payment' => 0],
            ],
        ],
        [
            'slug' => 'demo-market-2',
            'name' => 'سوق تجريبي 2',
            'owner' => ['name' => 'مالك تجريبي 2', 'phone' => '07800000002', 'password' => 'Owner2@12345'],
            'customers' => [
                ['name' => 'عميل بسوقين', 'phone' => '07800000012', 'purchase' => 30000, 'payment' => 10000],
            ],
        ],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo accounts have public passwords and must never be created outside a local environment.');
        }

        DB::transaction(function (): void {
            User::query()->updateOrCreate(['email' => self::ADMIN['email']], [
                'name' => 'مدير تجريبي',
                'role' => UserRole::SuperAdmin,
                'password' => self::ADMIN['password'],
                'is_super_admin' => true,
                'is_active' => true,
                'must_change_password' => false,
            ]);

            foreach (self::MARKETS as $market) {
                $this->seedMarket($market);
            }
        });
    }

    private function seedMarket(array $market): void
    {
        $tenant = Tenant::query()->where('slug', $market['slug'])->first();

        if (! $tenant) {
            $plan = Plan::query()->where('is_active', true)->orderBy('id')->firstOrFail();
            $tenant = app(TenantService::class)->create([
                'name' => $market['name'],
                'slug' => $market['slug'],
                'owner_name' => $market['owner']['name'],
                'phone' => $market['owner']['phone'],
            ], $plan, [...$market['owner'], 'must_change_password' => false]);
        }

        $tenant->subscription?->update([
            'status' => SubscriptionStatus::Active,
            'ends_at' => now()->addYear(),
            'trial_ends_at' => now()->addYear(),
        ]);
        $this->resetLogin($tenant->marketOwner()->firstOrFail(), $market['owner']['password']);

        foreach ($market['customers'] as $data) {
            $this->seedCustomer($tenant, $data);
        }
    }

    private function seedCustomer(Tenant $tenant, array $data): void
    {
        $customer = Customer::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'phone' => $data['phone']],
            ['name' => $data['name'], 'status' => 'active', 'credit_limit' => 0, 'balance' => 0],
        );
        $user = $customer->user()->first()
            ?? app(UserAccountService::class)->createCustomerUser($customer, self::CUSTOMER_PASSWORD, false);
        $this->resetLogin($user, self::CUSTOMER_PASSWORD);

        if (! $customer->wasRecentlyCreated) {
            return;
        }

        $ledger = app(DebtLedgerService::class);
        $ids = ['tenant_id' => $tenant->id, 'customer_id' => $customer->id];
        $ledger->addPurchase([...$ids, 'description' => 'مشتريات تجريبية', 'quantity' => 1, 'unit_price' => $data['purchase'], 'transaction_date' => today()]);

        if ($data['payment'] > 0) {
            app(InstallmentPaymentService::class)->payLegacy($customer, $data['payment']);
        }
    }

    private function resetLogin(User $user, string $password): void
    {
        $user->update(['password' => $password, 'is_active' => true, 'must_change_password' => false]);
    }
}
