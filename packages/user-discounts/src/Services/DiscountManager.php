<?php

namespace Taskb\UserDiscounts\Services;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Taskb\UserDiscounts\Events\DiscountApplied;
use Taskb\UserDiscounts\Events\DiscountAssigned;
use Taskb\UserDiscounts\Events\DiscountRevoked;
use Taskb\UserDiscounts\Exceptions\DiscountApplicationException;
use Taskb\UserDiscounts\Exceptions\DiscountNotEligibleException;
use Taskb\UserDiscounts\Models\Discount;
use Taskb\UserDiscounts\Models\DiscountAudit;
use Taskb\UserDiscounts\Models\UserDiscount;

class DiscountManager
{
    public function __construct(private readonly Application $app)
    {
    }

    public function assign(Model $user, Discount|int $discount, array $options = []): UserDiscount
    {
        $discount = $this->resolveDiscount($discount);
        $now = CarbonImmutable::now();

        if (! $discount->isActive($now)) {
            throw new DiscountNotEligibleException('Discount is not active.');
        }

        $usageLimit = $options['usage_limit']
            ?? $discount->max_uses_per_user
            ?? $this->config('default_usage_limit');

        return DB::transaction(function () use ($user, $discount, $usageLimit, $options, $now) {
            $attributes = [
                'user_type' => $user->getMorphClass(),
                'user_id' => $user->getKey(),
                'discount_id' => $discount->getKey(),
            ];

            /** @var UserDiscount|null $userDiscount */
            $userDiscount = UserDiscount::query()
                ->where($attributes)
                ->lockForUpdate()
                ->first();

            if ($userDiscount) {
                $userDiscount->fill([
                    'usage_limit' => $usageLimit,
                    'expires_at' => Arr::get($options, 'expires_at'),
                    'revoked_at' => null,
                ]);
            } else {
                $userDiscount = new UserDiscount($attributes + [
                    'assigned_at' => Arr::get($options, 'assigned_at', $now),
                    'usage_limit' => $usageLimit,
                    'expires_at' => Arr::get($options, 'expires_at'),
                ]);
            }

            $userDiscount->meta = Arr::get($options, 'meta');
            $userDiscount->save();

            $userDiscount->setRelation('discount', $discount);
            $userDiscount->setRelation('user', $user);

            $this->dispatcher()->dispatch(new DiscountAssigned($userDiscount));

            return $userDiscount->fresh();
        });
    }

    public function revoke(Model $user, Discount|int $discount): void
    {
        $discount = $this->resolveDiscount($discount);

        DB::transaction(function () use ($user, $discount) {
            /** @var UserDiscount|null $userDiscount */
            $userDiscount = UserDiscount::query()
                ->where('user_type', $user->getMorphClass())
                ->where('user_id', $user->getKey())
                ->where('discount_id', $discount->getKey())
                ->lockForUpdate()
                ->first();

            if (! $userDiscount || $userDiscount->isRevoked()) {
                return;
            }

            $userDiscount->revoked_at = CarbonImmutable::now();
            $userDiscount->save();

            $userDiscount->setRelation('discount', $discount);
            $userDiscount->setRelation('user', $user);

            $this->dispatcher()->dispatch(new DiscountRevoked($userDiscount));
        });
    }

    public function eligibleFor(Model $user, ?CarbonImmutable $at = null): Collection
    {
        $at = $at ?? CarbonImmutable::now();

        return UserDiscount::query()
            ->with('discount')
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->whereNull('revoked_at')
            ->get()
            ->filter(fn (UserDiscount $userDiscount) => $this->isEligible($userDiscount, $at))
            ->sortBy(fn (UserDiscount $userDiscount) => $this->stackingSortKey($userDiscount))
            ->values();
    }

    public function apply(Model $user, float|int|string $amount, array $options = []): DiscountApplicationResult
    {
        $amount = (float) $amount;
        $context = Arr::get($options, 'context', []);
        $asOf = Arr::get($options, 'as_of') ?? CarbonImmutable::now();

        return DB::transaction(function () use ($user, $amount, $context, $options, $asOf) {
            /** @var Collection<int, UserDiscount> $userDiscounts */
            $userDiscounts = UserDiscount::query()
                ->where('user_type', $user->getMorphClass())
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->with('discount')
                ->get();

            $eligible = $userDiscounts
                ->filter(fn (UserDiscount $userDiscount) => $this->isEligible($userDiscount, $asOf))
                ->sortBy(fn (UserDiscount $userDiscount) => $this->stackingSortKey($userDiscount))
                ->values();

            $reference = Arr::get($options, 'reference') ?: $this->makeReference($user, $amount, $eligible, $context);

            $existingAudit = DiscountAudit::query()
                ->where('user_type', $user->getMorphClass())
                ->where('user_id', $user->getKey())
                ->where('reference', $reference)
                ->first();

            if ($existingAudit) {
                return $this->resultFromAudit($existingAudit);
            }

            $calculated = $this->calculateApplication($amount, $eligible);
            /** @var DiscountApplicationResult $result */
            $result = $calculated['result'];
            /** @var array<int, UserDiscount> $applied */
            $applied = $calculated['applied'];

            foreach ($applied as $userDiscount) {
                $lockedDiscount = Discount::query()
                    ->whereKey($userDiscount->discount_id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedDiscount) {
                    throw new DiscountApplicationException('Failed to lock discount for application.');
                }

                if ($lockedDiscount->max_global_uses && $lockedDiscount->global_usage_count >= $lockedDiscount->max_global_uses) {
                    throw new DiscountNotEligibleException('Global usage cap reached.');
                }

                $userDiscount->increment('usage_count');
                $lockedDiscount->increment('global_usage_count');
            }

            $audit = DiscountAudit::query()->create([
                'user_type' => $user->getMorphClass(),
                'user_id' => $user->getKey(),
                'reference' => $reference,
                'original_amount' => $result->originalAmount,
                'discount_amount' => $result->discountAmount,
                'final_amount' => $result->finalAmount,
                'breakdown' => $result->breakdown,
                'context' => $context,
            ]);

            $audit->setRelation('user', $user);

            $this->dispatcher()->dispatch(new DiscountApplied($result, $audit));

            return $result;
        });
    }

    /**
     * @return array{result: DiscountApplicationResult, applied: array<int, UserDiscount>}
     */
    protected function calculateApplication(float $amount, Collection $eligible): array
    {
        $precision = (int) $this->config('rounding.precision', 2);
        $mode = (int) $this->config('rounding.mode', PHP_ROUND_HALF_UP);
        $percentageCap = (float) $this->config('max_percentage_cap', 100);

        $original = round($amount, $precision, $mode);
        $running = $original;
        $totalDiscount = 0.0;
        $appliedPercentage = 0.0;

        $breakdown = [];
        $applied = [];

        foreach ($eligible as $userDiscount) {
            $discount = $userDiscount->discount;
            if (! $discount) {
                continue;
            }

            $deduction = 0.0;

            switch ($discount->type) {
                case 'percentage':
                    $remainingCap = max(0.0, $percentageCap - $appliedPercentage);
                    if ($remainingCap <= 0.0) {
                        continue 2;
                    }

                    $percentage = min((float) $discount->value, $remainingCap);
                    $deduction = $running * ($percentage / 100);
                    $appliedPercentage += $percentage;
                    break;
                case 'fixed':
                    $deduction = min((float) $discount->value, $running);
                    break;
                default:
                    continue 2;
            }

            $deduction = round($deduction, $precision, $mode);
            if ($deduction <= 0.0) {
                continue;
            }

            $running = round(max(0.0, $running - $deduction), $precision, $mode);
            $totalDiscount = round($totalDiscount + $deduction, $precision, $mode);

            $entry = [
                'discount_id' => $discount->getKey(),
                'user_discount_id' => $userDiscount->getKey(),
                'type' => $discount->type,
                'label' => $discount->name,
                'value' => (float) $discount->value,
                'amount' => $deduction,
                'running_total' => $running,
            ];

            $breakdown[] = $entry;
            $applied[] = $userDiscount;
        }

        $result = new DiscountApplicationResult(
            originalAmount: $original,
            discountAmount: $totalDiscount,
            finalAmount: $running,
            breakdown: $breakdown,
            appliedDiscounts: $breakdown,
        );

        return [
            'result' => $result,
            'applied' => $applied,
        ];
    }

    protected function isEligible(UserDiscount $userDiscount, CarbonImmutable $at): bool
    {
        if ($userDiscount->isRevoked()) {
            return false;
        }

        if (! $userDiscount->hasUsageRemaining()) {
            return false;
        }

        if ($userDiscount->isExpired($at)) {
            return false;
        }

        $discount = $userDiscount->discount;
        if (! $discount) {
            return false;
        }

        return $discount->isActive($at);
    }

    protected function stackingSortKey(UserDiscount $userDiscount): string
    {
        $discount = $userDiscount->discount;
        $order = $this->stackingOrder($discount?->type);
        $priority = $discount?->stacking_priority ?? 0;

        return sprintf('%03d-%03d-%010d', $order, $priority, $discount?->id ?? 0);
    }

    protected function stackingOrder(?string $type): int
    {
        $orderMap = (array) $this->config('stacking_order', []);

        return $orderMap[$type] ?? 999;
    }

    protected function config(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->app['config']->get('user-discounts', []), $key, $default);
    }

    protected function resolveDiscount(Discount|int $discount): Discount
    {
        if ($discount instanceof Discount) {
            return $discount;
        }

        return Discount::query()->findOrFail($discount);
    }

    protected function makeReference(Model $user, float $amount, Collection $eligible, array $context): string
    {
        $parts = [
            $user->getMorphClass(),
            (string) $user->getKey(),
            number_format($amount, 4, '.', ''),
            json_encode($eligible->pluck('discount_id')->values(), JSON_THROW_ON_ERROR),
            json_encode($context, JSON_THROW_ON_ERROR),
        ];

        return 'ud-'.sha1(implode('|', $parts));
    }

    protected function resultFromAudit(DiscountAudit $audit): DiscountApplicationResult
    {
        return new DiscountApplicationResult(
            originalAmount: (float) $audit->original_amount,
            discountAmount: (float) $audit->discount_amount,
            finalAmount: (float) $audit->final_amount,
            breakdown: $audit->breakdown ?? [],
            appliedDiscounts: $audit->breakdown ?? [],
        );
    }

    protected function dispatcher(): Dispatcher
    {
        return $this->app['events'];
    }
}
