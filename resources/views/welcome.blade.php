<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Discounts Demo</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <style>
        :root { color-scheme: light; }
        body { font-family: 'Figtree', system-ui, sans-serif; margin: 0; background: #eef2ff; color: #1f2937; }
        main { padding: 3rem 1.5rem; max-width: 960px; margin: 0 auto; }
        h1 { font-size: 2.5rem; margin-bottom: 0.5rem; color: #1e293b; }
        p.lead { margin-bottom: 2rem; color: #475569; font-size: 1.05rem; }
        .card { background: #fff; border-radius: .75rem; border: 1px solid #e2e8f0; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 15px 30px -20px rgba(15, 23, 42, 0.3); }
        .card h2 { margin-top: 0; font-size: 1.25rem; color: #1f2937; }
        .card form { display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end; }
        .card label { display: block; font-weight: 600; color: #0f172a; margin-bottom: .35rem; }
        .card input[type="number"] { padding: .75rem 1rem; border-radius: .5rem; border: 1px solid #cbd5f5; font-size: 1rem; min-width: 200px; }
        .card button { padding: .75rem 1.5rem; border-radius: .5rem; border: none; background: linear-gradient(135deg, #2563eb, #7c3aed); color: #fff; font-weight: 600; cursor: pointer; transition: transform .12s ease, box-shadow .12s ease; }
        .card button:hover { transform: translateY(-1px); box-shadow: 0 12px 22px -18px rgba(37, 99, 235, 0.8); }
        .pill { display: inline-flex; align-items: center; gap: .5rem; background: #dbeafe; color: #1d4ed8; padding: .35rem .75rem; border-radius: 9999px; font-size: .875rem; font-weight: 600; }
        .messages { margin-bottom: 1.5rem; }
        .messages li { list-style: none; margin: 0 0 .5rem; padding: .75rem 1rem; border-radius: .65rem; background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .result { margin-top: 1.5rem; padding: 1.5rem; border: 1px solid #c7d2fe; border-radius: .75rem; background: #eef2ff; }
        .result strong { display: inline-block; min-width: 160px; }
        .breakdown-table { width: 100%; margin-top: 1rem; border-collapse: collapse; }
        .breakdown-table th, .breakdown-table td { padding: .75rem; border-bottom: 1px solid #cbd5f5; text-align: left; }
        .breakdown-table th { text-transform: uppercase; font-size: .75rem; letter-spacing: .08em; color: #334155; }
        .empty { padding: 1.5rem; border: 1px dashed #cbd5e1; border-radius: .75rem; background: #f8fafc; color: #334155; }
    </style>
</head>
<body>
<main>
    <h1>User Discount Dashboard</h1>
    <p class="lead">
        A demo setup automatically provisions a sample user and a 10% welcome discount so you can simulate stacking,
        idempotent application, and usage tracking without additional seeding.
    </p>

    @if (! empty($messages))
        <ul class="messages">
            @foreach ($messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif

    <div class="card">
        <h2>Apply Discounts</h2>
        <p class="lead" style="margin-top:0; font-size: .95rem;">
            Enter a checkout amount to run it through the package. The same reference is reused per amount to keep
            applications idempotent; change the number to simulate new orders.
        </p>
        <form method="POST" action="{{ url('/') }}">
            @csrf
            <div>
                <label for="amount">Order Amount</label>
                <input id="amount" name="amount" type="number" step="0.01" min="0" value="{{ number_format((float) $requestedAmount, 2, '.', '') }}" required>
            </div>
            <button type="submit">Apply Discount</button>
            <span class="pill">User: {{ $user->name }} ({{ $user->email }})</span>
        </form>

        @if ($result)
            <div class="result">
                <div><strong>Original:</strong> {{ number_format($result->originalAmount, 2) }}</div>
                <div><strong>Total Discount:</strong> -{{ number_format($result->discountAmount, 2) }}</div>
                <div><strong>Final Amount:</strong> {{ number_format($result->finalAmount, 2) }}</div>

                @if (! empty($result->breakdown))
                    <table class="breakdown-table">
                        <thead>
                            <tr>
                                <th>Discount</th>
                                <th>Type</th>
                                <th>Value</th>
                                <th>Amount</th>
                                <th>Running Total</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($result->breakdown as $entry)
                            <tr>
                                <td>{{ $entry['label'] }}</td>
                                <td>{{ ucfirst($entry['type']) }}</td>
                                <td>
                                    @if ($entry['type'] === 'percentage')
                                        {{ number_format($entry['value'], 2) }}%
                                    @else
                                        {{ number_format($entry['value'], 2) }}
                                    @endif
                                </td>
                                <td>-{{ number_format($entry['amount'], 2) }}</td>
                                <td>{{ number_format($entry['running_total'], 2) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endif
    </div>

    @if ($discounts->isEmpty())
        <div class="empty">No active discounts were found for the demo user.</div>
    @else
        @include('user-discounts::discounts.index', ['discounts' => $discounts])
    @endif
</main>
</body>
</html>
