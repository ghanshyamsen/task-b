<?php

namespace Tests\Unit\UserDiscounts;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Taskb\UserDiscounts\Models\Discount;
use Taskb\UserDiscounts\Models\DiscountAudit;
use Taskb\UserDiscounts\Models\UserDiscount;
use Taskb\UserDiscounts\Services\DiscountManager;
use Tests\TestCase;

class DiscountManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_applies_percentage_discount_and_respects_usage_cap(): void
    {
        /** @var DiscountManager $manager */
        $manager = $this->app->make(DiscountManager::class);

        $user = User::create([
            'name' => 'Demo User',
            'email' => 'demo@example.com',
            'password' => bcrypt('secret'),
        ]);

        $discount = Discount::create([
            'name' => 'Loyalty 10%',
            'code' => 'LOYALTY10',
            'type' => 'percentage',
            'value' => 10,
            'active' => true,
            'stacking_priority' => 1,
            'max_uses_per_user' => 1,
        ]);

        $manager->assign($user, $discount);

        $eligible = $manager->eligibleFor($user);
        $this->assertCount(1, $eligible);
        $this->assertTrue($eligible->first()->discount->is($discount));

        $result = $manager->apply($user, 200.00, ['reference' => 'order-2001']);

        $this->assertSame(200.0, $result->originalAmount);
        $this->assertSame(20.0, $result->discountAmount);
        $this->assertSame(180.0, $result->finalAmount);
        $this->assertNotEmpty($result->breakdown);

        $userDiscount = UserDiscount::firstOrFail();
        $this->assertSame(1, $userDiscount->usage_count);

        $discount->refresh();
        $this->assertSame(1, $discount->global_usage_count);

        $repeat = $manager->apply($user, 200.00, ['reference' => 'order-2001']);
        $this->assertSame(20.0, $repeat->discountAmount);
        $this->assertSame(180.0, $repeat->finalAmount);
        $this->assertSame(1, DiscountAudit::count(), 'Expected idempotent apply to reuse existing audit record.');

        $secondReference = $manager->apply($user, 200.00, ['reference' => 'order-2002']);
        $this->assertSame(0.0, $secondReference->discountAmount);
        $this->assertSame(200.0, $secondReference->finalAmount);

        $userDiscount->refresh();
        $this->assertSame(1, $userDiscount->usage_count, 'Usage count should not increment past limit.');
        $this->assertCount(0, $manager->eligibleFor($user));
    }
}
