<?php

declare(strict_types=1);

namespace Vanadi\Account\Support;

/**
 * Normalises Filament Grid line state into invoice factory rows.
 * The product column is named `product`; its stored attribute is `product_id`.
 */
final class InvoiceGridLines
{
    /**
     * @param  array<int|string, mixed>  $lines
     * @return list<array{product_id: int|string, quantity: mixed, price_unit: mixed, discount: mixed, name: mixed}>
     */
    public static function rows(array $lines): array
    {
        $rows = [];

        foreach ($lines as $row) {
            if (! is_array($row)) {
                continue;
            }

            $productId = $row['product'] ?? $row['product_id'] ?? null;

            if (blank($productId)) {
                continue;
            }

            $rows[] = [
                'product_id' => $productId,
                'quantity' => $row['quantity'] ?? 1,
                'price_unit' => $row['price_unit'] ?? 0,
                'discount' => $row['discount'] ?? 0,
                'name' => $row['name'] ?? null,
            ];
        }

        return $rows;
    }
}
