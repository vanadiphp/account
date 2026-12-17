# Vanadi Account

Odoo-style accounting core for [Laravel](https://laravel.com) / [Filament](https://filamentphp.com): journals, taxes, partners, products, and **invoices as `account.move` records**.

[![CI](https://img.shields.io/github/actions/workflow/status/vanadiphp/account/ci.yml?branch=main&label=CI&style=for-the-badge&logo=github&labelColor=1e2340)](https://github.com/vanadiphp/account/actions/workflows/ci.yml)
[![Coverage](https://img.shields.io/badge/coverage-100%25%20domain-brightgreen?style=for-the-badge&labelColor=1e2340)](https://github.com/vanadiphp/account/actions/workflows/ci.yml)
[![PHP Version](https://img.shields.io/badge/PHP-%5E8.3-777BB4?style=for-the-badge&logo=php&logoColor=white&labelColor=1e2340)](composer.json)
[![Filament Version](https://img.shields.io/badge/Filament-%5E4.0%20%7C%20%5E5.0-5b5bf0?style=for-the-badge&labelColor=1e2340)](https://filamentphp.com)
[![License: MIT](https://img.shields.io/badge/license-MIT-5b5bf0?style=for-the-badge&logo=opensourceinitiative&logoColor=white&labelColor=1e2340)](LICENSE.md)

![Vanadi Account](docs/images/thumbnail.jpg)

> Brand: **Vanadi** · Packagist: `vanadiphp/account`  
> Country pack: [`vanadiphp/l10n-ke`](https://github.com/vanadiphp/l10n-ke) · Fiscalization: [`vanadiphp/etims`](https://github.com/vanadiphp/etims)

## Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Core flow](#core-flow)
- [Filament](#filament)
- [Testing](#testing)
- [Security](#security)
- [License](#license)

## Requirements

| Package | Version |
|---------|---------|
| PHP | ^8.3 |
| Filament | ^4.0 \| ^5.0 |
| Laravel (via Filament / Testbench) | 11.x – 13.x |
| `coolsam/filament-grid` | ^1.0 |

## Installation

```bash
composer require vanadiphp/account
php artisan vendor:publish --tag="vanadi-account-config"
php artisan migrate
```

Register on a Filament panel:

```php
use Vanadi\Account\AccountPlugin;

->plugin(AccountPlugin::make())
```

Local path develop of `filament-grid` (optional):

```bash
composer config repositories.filament-grid path ../../filament-grid
composer require coolsam/filament-grid:@dev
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

Country packs register a `ChartTemplate` (e.g. `ke`).

```bash
php artisan vanadi-account:install-chart {company} ke
```

## Filament

`AccountPlugin` ships Company, Partner, Product (grid), Move (Notebook + GridField lines), Journal, Tax, CoA, **Setup wizard**, and **Accounting health** widget. Depends on [`coolsam/filament-grid`](https://github.com/coolsam726/filament-grid).

## Testing

```bash
composer test
# or
vendor/bin/pest
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G
```

CI enforces **100% line coverage** of domain `src/` (Filament UI and thin Eloquent models excluded from the clover gate; behaviour is still covered by feature tests).

## Security

See [SECURITY.md](SECURITY.md). Never commit production fiscal credentials.

## License

MIT. See [LICENSE.md](LICENSE.md) if present, otherwise the MIT license file in this repository.

## Funding

Support development via [GitHub Sponsors](https://github.com/sponsors/coolsam726).
