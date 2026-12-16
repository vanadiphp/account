# vanadiphp/account

Vanadi accounting core for Laravel / Filament — Odoo-style **journals, taxes, and account moves** (customer invoices are `out_invoice` moves).

> Brand: **Vanadi** · Packagist: `vanadiphp/account`  
> Country packs: `vanadiphp/l10n-ke` · Fiscalization: `vanadiphp/etims`

## Status

Phase A+B domain + Filament resources (Company, Partner, Product, Move, Journal). Customer invoices, vendor bills, payments against AR/AP residual, optional eTIMS fiscalize.

## Install

```bash
composer require vanadiphp/account
php artisan vendor:publish --tag="vanadi-account-config"
php artisan migrate
```

Register on a Filament panel when you add resources:

```php
use Vanadi\Account\AccountPlugin;

->plugin(AccountPlugin::make())
```

## Core flow

```php
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Account\Services\RegisterPaymentService;

app(ChartInstaller::class)->install($company, 'generic');

$invoice = app(InvoiceFactory::class)->draft($company, $partner, [
    ['product' => $product, 'quantity' => 2, 'price_unit' => '1000'],
]);

$posted = app(PostMoveService::class)->post($invoice);
app(RegisterPaymentService::class)->register($posted, '500');
```

Country packs register a `ChartTemplate` (e.g. `ke`) via `config/vanadi-account.php` → `chart_templates` or the registry.

```bash
php artisan vanadi-account:install-chart {company} ke
```

## Develop

```bash
cd ~/Projects/vanadiphp/account
composer install
vendor/bin/pest
```

## License

MIT
