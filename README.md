# User Discounts Package Demo

This repository contains a Laravel 12 application showcasing a reusable user-level discounts package. The package is built to be dropped into any Laravel project via Composer and includes deterministic stacking, auditing, and concurrency-safe usage tracking.

## Features

- PSR-4 Laravel package (`packages/user-discounts`) installable via Composer.
- Configurable discount stacking order, rounding precision, and percentage cap.
- Discount lifecycle helpers: assign, revoke, eligibleFor, and apply.
- Eloquent models for `Discount`, `UserDiscount`, and `DiscountAudit` with migrations.
- Events dispatched on assignment, revocation, and successful application.
- Idempotent discount application with per-user and global usage limits enforced inside DB transactions.
- Publishable Blade view that renders a responsive discount dashboard.
- Demo UI at `/` that provisions a sample user/discount and lets you test discount application interactively.
- PHPUnit unit test covering discount application and usage cap behaviour.

## Requirements

- PHP 8.2+
- Laravel 12.x
- MySQL (or SQLite with PDO) for running tests / migrations.

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
```

If you want to install the package in another project, add the path repository entry and require `taskb/user-discounts` in that app’s `composer.json`.

## Demo UI

Visit `/` (or `http://localhost/taskb` depending on your web server) to load the demo dashboard.

- A demo user and a 10% percentage discount are provisioned automatically.
- Use the order amount form to call the package’s `apply()` method and inspect the resulting totals and breakdowns.
- The table beneath shows the active discounts and their usage counts.

## Testing

Ensure a database is configured in `.env.testing` (included) and run:

```bash
php artisan migrate --env=testing --database=mysql
php artisan test --testsuite=Unit
```

If you have SQLite available, you can switch the testing connection back to the default in-memory database by editing `phpunit.xml`.

## Package Structure

```
packages/user-discounts/
├─ composer.json
├─ config/discounts.php
├─ database/migrations/
├─ resources/views/discounts/index.blade.php
└─ src/
   ├─ DiscountServiceProvider.php
   ├─ Events/
   ├─ Exceptions/
   ├─ Models/
   ├─ Services/DiscountManager.php
   └─ Services/DiscountApplicationResult.php
```

The service provider registers the manager singleton, publishes config/migrations/views, and loads package migrations automatically.

## Usage (Code)

```php
use Taskb\UserDiscounts\Models\Discount;
use Taskb\UserDiscounts\Services\DiscountManager;

$manager = app(DiscountManager::class);
$discount = Discount::create([
    'name' => 'VIP 20%',
    'type' => 'percentage',
    'value' => 20,
]);

$manager->assign($user, $discount);

if ($manager->eligibleFor($user)->isNotEmpty()) {
    $result = $manager->apply($user, 150.00, ['reference' => 'order-1001']);
}
```

## Configuration

Publish the config to customise stacking and rounding:

```bash
php artisan vendor:publish --tag=user-discounts-config
```

Config options include stacking order (`percentage` vs `fixed`), maximum cumulative percentage discount, rounding precision/mode, and a default usage limit.

## Events

- `Taskb\UserDiscounts\Events\DiscountAssigned`
- `Taskb\UserDiscounts\Events\DiscountRevoked`
- `Taskb\UserDiscounts\Events\DiscountApplied`

Listen for these events to integrate with notification, analytics, or audit pipelines.

## License

MIT
