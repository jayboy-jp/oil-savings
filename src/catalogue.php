<?php

declare(strict_types=1);

// Read-only reference data: product types with their % saved, and VITO models.

/** @return array<int, array{id: int, name: string, description: string, saving_percent: string}> Keyed by id. */
function product_types(): array
{
    $rows = db()->query(
        'SELECT id, name, description, saving_percent FROM product_types ORDER BY sort_order, name'
    )->fetchAll();

    return array_column($rows, null, 'id');
}

/** @return array<string, list<array<string, mixed>>> Products grouped by category. */
function products_by_category(): array
{
    $rows = db()->query(
        'SELECT name, category, description, filtration_lpm, suits FROM products ORDER BY sort_order, name'
    )->fetchAll();

    $grouped = [];
    foreach ($rows as $row) {
        $grouped[$row['category']][] = $row;
    }

    return $grouped;
}
