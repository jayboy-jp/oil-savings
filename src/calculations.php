<?php

declare(strict_types=1);

// Database access for saved calculations. Every query is filtered by user_id, so
// one user can never read or change another user's rows by guessing an id.

/** @return list<array<string, mixed>> Newest first. */
function list_calculations(int $userId): array
{
    $statement = db()->prepare(
        'SELECT c.*, t.name AS product_type
           FROM calculations c
           JOIN product_types t ON t.id = c.product_type_id
          WHERE c.user_id = ?
          ORDER BY c.created_at DESC, c.id DESC'
    );
    $statement->execute([$userId]);

    return $statement->fetchAll();
}

/** @return array<string, mixed>|null */
function find_calculation(int $id, int $userId): ?array
{
    $statement = db()->prepare('SELECT * FROM calculations WHERE id = ? AND user_id = ?');
    $statement->execute([$id, $userId]);

    return $statement->fetch() ?: null;
}

/**
 * Insert a calculation, or update the one with $id if given.
 *
 * @param array<string, mixed> $values Output of validate_calculation().
 */
function save_calculation(int $userId, array $values, float $savingPercent, ?int $id = null): void
{
    // Results are always computed here, never taken from the browser.
    $results = calculate_savings($values['weekly_litres'], $values['price_per_litre'], $savingPercent);

    $columns = [
        'product_type_id' => $values['product_type_id'],
        'label' => $values['label'],
        'weekly_litres' => $values['weekly_litres'],
        'price_per_litre' => $values['price_per_litre'],
        'saving_percent' => $savingPercent,
        'litres_saved' => $results['litres_saved'],
        'money_saved' => $results['money_saved'],
        'co2_saved_kg' => $results['co2_saved_kg'],
        'device_price' => $values['device_price'],
        'yearly_filter_cost' => $values['yearly_filter_cost'],
    ];
    $names = array_keys($columns);

    if ($id === null) {
        $sql = 'INSERT INTO calculations (user_id, ' . implode(', ', $names) . ')
                VALUES (?' . str_repeat(', ?', count($names)) . ')';
        $parameters = [$userId, ...array_values($columns)];
    } else {
        $sql = 'UPDATE calculations SET ' . implode(' = ?, ', $names) . ' = ?
                WHERE id = ? AND user_id = ?';
        $parameters = [...array_values($columns), $id, $userId];
    }

    db()->prepare($sql)->execute($parameters);
}

/** @return bool False when there was nothing of this user's to delete. */
function delete_calculation(int $id, int $userId): bool
{
    $statement = db()->prepare('DELETE FROM calculations WHERE id = ? AND user_id = ?');
    $statement->execute([$id, $userId]);

    return $statement->rowCount() > 0;
}

/**
 * Yearly savings added up over a user's calculations.
 *
 * @param list<array<string, mixed>> $calculations
 * @return array{money_saved: float, litres_saved: float, co2_saved_kg: float}
 */
function total_savings(array $calculations): array
{
    $totals = ['money_saved' => 0.0, 'litres_saved' => 0.0, 'co2_saved_kg' => 0.0];

    foreach ($calculations as $calculation) {
        foreach ($totals as $key => $sum) {
            $totals[$key] = $sum + (float) $calculation[$key];
        }
    }

    return $totals;
}
