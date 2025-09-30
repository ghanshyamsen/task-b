<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Taskb\UserDiscounts\Exceptions\DiscountApplicationException;
use Taskb\UserDiscounts\Exceptions\DiscountNotEligibleException;
use Taskb\UserDiscounts\Models\Discount;
use Taskb\UserDiscounts\Models\UserDiscount;
use Taskb\UserDiscounts\Services\DiscountManager;

class DiscountDemoController extends Controller
{
    public function __invoke(Request $request, DiscountManager $manager)
    {
        $messages = [];
        $result = null;

        $user = User::query()->firstOrCreate(
            ['email' => 'demo-user@example.com'],
            [
                'name' => 'Demo User',
                'password' => bcrypt('secret'),
            ]
        );

        $discount = Discount::query()->firstOrCreate(
            ['code' => 'DEMO10'],
            [
                'name' => 'Demo Welcome 10%',
                'type' => 'percentage',
                'value' => 10,
                'active' => true,
                'stacking_priority' => 1,
            ]
        );

        $existingAssignment = UserDiscount::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->where('discount_id', $discount->getKey())
            ->exists();

        if (! $existingAssignment) {
            $manager->assign($user, $discount);
        }

        if ($request->isMethod('post')) {
            $amount = (float) $request->input('amount');

            if ($amount <= 0) {
                $messages[] = 'Enter an order amount greater than zero to test the discount application.';
            } else {
                try {
                    $result = $manager->apply($user, $amount, [
                        'reference' => 'demo-'.sha1($amount),
                        'context' => ['triggered_via' => 'demo-dashboard'],
                    ]);
                } catch (DiscountNotEligibleException|DiscountApplicationException $exception) {
                    $messages[] = $exception->getMessage();
                }
            }
        }

        return view('welcome', [
            'user' => $user,
            'discounts' => $manager->eligibleFor($user),
            'result' => $result,
            'messages' => $messages,
            'requestedAmount' => $request->input('amount', 125.00),
        ]);
    }
}
