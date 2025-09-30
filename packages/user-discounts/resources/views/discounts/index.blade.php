@php
    $discounts = collect($discounts ?? []);
    $maxPercentage = config('user-discounts.max_percentage_cap');
    $rounding = config('user-discounts.rounding');
@endphp

<section class="user-discounts" aria-labelledby="user-discounts-heading">
    <header>
        <h2 id="user-discounts-heading">Available Discounts</h2>
        <p class="user-discounts__summary">
            Discounts apply in deterministic stacking order. Percentage discounts are capped at {{ $maxPercentage }}%
            per application and rounded with precision {{ $rounding['precision'] ?? 2 }}.
        </p>
    </header>

    @if ($discounts->isEmpty())
        <p class="user-discounts__empty">No discounts are currently assigned to this user.</p>
    @else
        <div class="user-discounts__table-wrapper">
            <table class="user-discounts__table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Type</th>
                        <th scope="col">Value</th>
                        <th scope="col">Usage</th>
                        <th scope="col">Valid Through</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($discounts as $userDiscount)
                    @php
                        $discount = $userDiscount->discount;
                        $usageLimit = $userDiscount->usage_limit;
                        $usageDisplay = $usageLimit === null
                            ? $userDiscount->usage_count
                            : sprintf('%d / %d', $userDiscount->usage_count, $usageLimit);
                    @endphp
                    <tr>
                        <td data-label="Name">
                            <strong>{{ $discount->name }}</strong>
                            @if ($discount->description)
                                <span class="user-discounts__description">{{ $discount->description }}</span>
                            @endif
                        </td>
                        <td data-label="Type" class="user-discounts__type">{{ ucfirst($discount->type) }}</td>
                        <td data-label="Value">
                            @if ($discount->type === 'percentage')
                                {{ number_format($discount->value, 2) }}%
                            @else
                                {{ number_format($discount->value, 2) }}
                            @endif
                        </td>
                        <td data-label="Usage">{{ $usageDisplay }}</td>
                        <td data-label="Valid Through">
                            @if ($userDiscount->expires_at)
                                {{ $userDiscount->expires_at->toDayDateTimeString() }}
                            @elseif ($discount->ends_at)
                                {{ $discount->ends_at->toDayDateTimeString() }}
                            @else
                                <span class="user-discounts__badge">No expiry</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

@pushOnce('styles')
    <style>
        .user-discounts { font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; padding: 1.5rem; background: #f8fafc; border-radius: .75rem; border: 1px solid #e2e8f0; }
        .user-discounts header { margin-bottom: 1rem; }
        .user-discounts__summary { color: #475569; margin-top: .25rem; }
        .user-discounts__empty { color: #475569; font-style: italic; }
        .user-discounts__table-wrapper { overflow-x: auto; }
        .user-discounts__table { width: 100%; border-collapse: collapse; }
        .user-discounts__table th,
        .user-discounts__table td { padding: .75rem; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .user-discounts__table th { font-size: .875rem; text-transform: uppercase; letter-spacing: .05em; color: #0f172a; }
        .user-discounts__description { display: block; font-size: .875rem; color: #64748b; margin-top: .25rem; }
        .user-discounts__type { text-transform: capitalize; }
        .user-discounts__badge { display: inline-block; padding: .25rem .5rem; background: #e0f2fe; color: #0369a1; border-radius: 9999px; font-size: .75rem; }
        @media (max-width: 640px) {
            .user-discounts__table thead { display: none; }
            .user-discounts__table tr { display: block; border-bottom: 1px solid #e2e8f0; margin-bottom: 1rem; }
            .user-discounts__table td { display: flex; justify-content: space-between; padding: .5rem 0; border: none; }
            .user-discounts__table td::before { content: attr(data-label); font-weight: 600; color: #0f172a; }
            .user-discounts__table td > *:not(.user-discounts__description) { margin-left: 1rem; }
        }
    </style>
@endpushOnce
