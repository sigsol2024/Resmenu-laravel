<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Manager;
use App\Models\Restaurant;
use App\Models\Subscription;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminSubscriptionChangePlanTest extends TestCase
{
    private function schemaReady(): bool
    {
        try {
            return Schema::hasTable('restaurants')
                && Schema::hasTable('admins')
                && Schema::hasTable('managers')
                && Schema::hasTable('subscriptions')
                && Schema::hasTable('subscription_plans');
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array{admin:Admin, restaurant:Restaurant, basic_id:int, pro_id:int}|null */
    private function seedContext(): ?array
    {
        $admin = Admin::query()->where('username', 'staging-admin')->first();
        if (! $admin) {
            return null;
        }

        $suffix = uniqid();
        $basicId = (int) DB::table('subscription_plans')->insertGetId([
            'name' => 'Change Basic '.$suffix,
            'slug' => 'change-basic-'.$suffix,
            'monthly_price' => 10000,
            'annual_price' => 120000,
            'max_categories' => 10,
            'max_menu_items' => 50,
            'max_qr_styles' => 3,
            'max_templates' => 3,
            'is_active' => 1,
            'display_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $proId = (int) DB::table('subscription_plans')->insertGetId([
            'name' => 'Change Pro '.$suffix,
            'slug' => 'change-pro-'.$suffix,
            'monthly_price' => 20000,
            'annual_price' => 240000,
            'max_categories' => 50,
            'max_menu_items' => 200,
            'max_qr_styles' => 5,
            'max_templates' => 5,
            'is_active' => 1,
            'display_order' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $restaurant = Restaurant::create([
            'name' => 'Change Plan Cafe '.$suffix,
            'slug' => 'change-plan-'.$suffix,
            'email' => 'change-plan-'.$suffix.'@example.com',
            'is_active' => 1,
            'template_id' => 4,
        ]);
        Manager::create([
            'username' => 'change-mgr-'.$suffix,
            'email' => 'change-mgr-'.$suffix.'@example.com',
            'password_hash' => Hash::make('password12'),
            'restaurant_id' => $restaurant->id,
        ]);

        return [
            'admin' => $admin,
            'restaurant' => $restaurant,
            'basic_id' => $basicId,
            'pro_id' => $proId,
        ];
    }

    public function test_admin_can_upgrade_and_downgrade_plan_immediately(): void
    {
        if (! $this->schemaReady()) {
            $this->markTestSkipped('Database schema not available.');
        }
        $ctx = $this->seedContext();
        if (! $ctx) {
            $this->markTestSkipped('Staging admin not available.');
        }

        Carbon::setTestNow(Carbon::parse('2026-07-01 12:00:00'));
        $periodEnd = Carbon::parse('2026-08-01 12:00:00');
        $subscription = Subscription::forceCreate([
            'restaurant_id' => $ctx['restaurant']->id,
            'plan_id' => $ctx['basic_id'],
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'current_period_start' => Carbon::parse('2026-07-01 12:00:00'),
            'current_period_end' => $periodEnd,
        ]);

        $this->actingAs($ctx['admin'], 'admin')
            ->patch(route('admin.subscriptions.update', $subscription), [
                'action' => 'change_plan',
                'plan_id' => $ctx['pro_id'],
                'billing_cycle' => 'monthly',
            ])
            ->assertRedirect();

        $subscription->refresh();
        $this->assertSame($ctx['pro_id'], (int) $subscription->plan_id);
        $this->assertSame('monthly', $subscription->billing_cycle);
        $this->assertTrue($subscription->current_period_end->equalTo($periodEnd));

        $this->actingAs($ctx['admin'], 'admin')
            ->patch(route('admin.subscriptions.update', $subscription), [
                'action' => 'change_plan',
                'plan_id' => $ctx['basic_id'],
                'billing_cycle' => 'annual',
            ])
            ->assertRedirect();

        $subscription->refresh();
        $this->assertSame($ctx['basic_id'], (int) $subscription->plan_id);
        $this->assertSame('annual', $subscription->billing_cycle);
        $this->assertTrue($subscription->current_period_end->equalTo($periodEnd));

        Carbon::setTestNow();
    }

    public function test_admin_cannot_change_to_same_plan_and_cycle(): void
    {
        if (! $this->schemaReady()) {
            $this->markTestSkipped('Database schema not available.');
        }
        $ctx = $this->seedContext();
        if (! $ctx) {
            $this->markTestSkipped('Staging admin not available.');
        }

        $subscription = Subscription::forceCreate([
            'restaurant_id' => $ctx['restaurant']->id,
            'plan_id' => $ctx['basic_id'],
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'current_period_end' => now()->addMonth(),
        ]);

        $this->actingAs($ctx['admin'], 'admin')
            ->from(route('admin.subscriptions.index'))
            ->patch(route('admin.subscriptions.update', $subscription), [
                'action' => 'change_plan',
                'plan_id' => $ctx['basic_id'],
                'billing_cycle' => 'monthly',
            ])
            ->assertRedirect(route('admin.subscriptions.index'))
            ->assertSessionHas('error');
    }

    public function test_admin_change_plan_blocked_when_pending_payment_exists(): void
    {
        if (! $this->schemaReady() || ! Schema::hasTable('payments')) {
            $this->markTestSkipped('Database schema not available.');
        }
        $ctx = $this->seedContext();
        if (! $ctx) {
            $this->markTestSkipped('Staging admin not available.');
        }

        $subscription = Subscription::forceCreate([
            'restaurant_id' => $ctx['restaurant']->id,
            'plan_id' => $ctx['basic_id'],
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'current_period_end' => now()->addMonth(),
        ]);

        $payment = [
            'restaurant_id' => $ctx['restaurant']->id,
            'subscription_id' => $subscription->id,
            'amount' => 10000,
            'payment_gateway' => 'manual',
            'transaction_reference' => 'PENDING-'.uniqid(),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('payments', 'plan_id')) {
            $payment['plan_id'] = $ctx['pro_id'];
        }
        if (Schema::hasColumn('payments', 'billing_cycle')) {
            $payment['billing_cycle'] = 'monthly';
        }
        DB::table('payments')->insert($payment);

        $this->actingAs($ctx['admin'], 'admin')
            ->from(route('admin.subscriptions.index'))
            ->patch(route('admin.subscriptions.update', $subscription), [
                'action' => 'change_plan',
                'plan_id' => $ctx['pro_id'],
                'billing_cycle' => 'monthly',
            ])
            ->assertRedirect(route('admin.subscriptions.index'))
            ->assertSessionHas('error');

        $subscription->refresh();
        $this->assertSame($ctx['basic_id'], (int) $subscription->plan_id);
    }
}
