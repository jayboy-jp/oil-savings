<?php

declare(strict_types=1);

// Pure calculation and validation: no database, no session. The savings formulas
// follow the public calculator on vito.ag (js/calculator.js). The same arithmetic
// runs in the browser for the live preview (public/assets/js/calculator.js).

const WEEKS_PER_YEAR = 52;
const CO2_KG_PER_LITRE = 0.25;

const LITRES_MIN = 1;
const LITRES_MAX = 10000;
const PRICE_MIN = 0.10;
const PRICE_MAX = 100;
const COST_MAX = 1000000;

/**
 * @return array{yearly_litres: float, yearly_cost: float, litres_saved: float, money_saved: float, co2_saved_kg: float}
 */
function calculate_savings(float $weeklyLitres, float $pricePerLitre, float $savingPercent): array
{
    // Inputs have at most two decimals, so work in whole hundredths. Integer maths
    // rounds half cents up the same way here and in the browser preview.
    $litres = (int) round($weeklyLitres * 100);
    $price = (int) round($pricePerLitre * 100);
    $percent = (int) round($savingPercent * 100);
    $co2 = (int) round(CO2_KG_PER_LITRE * 100);

    $yearly = $litres * WEEKS_PER_YEAR;     // litres x 100
    $saved = $yearly * $percent;            // litres saved x 1,000,000

    return [
        'yearly_litres' => $yearly / 100.0,
        'yearly_cost' => intdiv($yearly * $price + 50, 100) / 100.0,
        'litres_saved' => intdiv($saved + 5000, 10000) / 100.0,
        'money_saved' => intdiv($saved * $price + 500000, 1000000) / 100.0,
        'co2_saved_kg' => intdiv($saved * $co2 + 500000, 1000000) / 100.0,
    ];
}

/**
 * Months until the yearly saving, less filter costs, has paid for the device.
 * Null when no price was given or the saving never covers it.
 */
function payback_months(float $moneySaved, ?float $devicePrice, ?float $yearlyFilterCost): ?float
{
    $netSaving = $moneySaved - ($yearlyFilterCost ?? 0);

    if ($devicePrice === null || $devicePrice <= 0 || $netSaving <= 0) {
        return null;
    }

    // Written out, not round(), to match the browser exactly.
    return floor($devicePrice / $netSaving * 12 * 10 + 0.5) / 10;
}

/** A decimal typed by a person ("1.85" or "1,85") within a range, or null. */
function parse_decimal(string $input, float $min, float $max): ?float
{
    $input = trim($input);
    if (preg_match('/^\d{1,7}([.,]\d{1,2})?$/D', $input) !== 1) {
        return null;
    }

    $value = (float) str_replace(',', '.', $input);

    return $value >= $min && $value <= $max ? $value : null;
}

/**
 * Check a submitted calculator form.
 *
 * @param array<string, string> $input        Raw field values.
 * @param array<int, array>     $productTypes Allowed product types, keyed by id.
 * @return array{0: array<string, mixed>, 1: list<string>} Clean values and error messages.
 */
function validate_calculation(array $input, array $productTypes): array
{
    $errors = [];

    $label = trim($input['label'] ?? '');
    if ($label === '' || !mb_check_encoding($label, 'UTF-8') || mb_strlen($label) > 100) {
        $errors[] = 'Give the calculation a name (up to 100 characters).';
    }

    $weeklyLitres = parse_decimal($input['weekly_litres'] ?? '', LITRES_MIN, LITRES_MAX);
    if ($weeklyLitres === null) {
        $errors[] = 'Enter the oil used per week, between ' . LITRES_MIN . ' and ' . number_format(LITRES_MAX) . ' litres.';
    }

    $price = parse_decimal($input['price_per_litre'] ?? '', PRICE_MIN, PRICE_MAX);
    if ($price === null) {
        $errors[] = 'Enter the oil price per litre, between €' . number_format(PRICE_MIN, 2) . ' and €' . PRICE_MAX . '.';
    }

    $productTypeId = (int) ($input['product_type_id'] ?? 0);
    if (!isset($productTypes[$productTypeId])) {
        $errors[] = 'Choose what you mostly fry.';
    }

    // Both cost fields are optional: empty is fine, anything else must be a valid amount.
    $costs = ['device_price' => 'purchase price', 'yearly_filter_cost' => 'yearly filter cost'];
    $values = [];
    foreach ($costs as $field => $name) {
        $raw = trim($input[$field] ?? '');
        $values[$field] = $raw === '' ? null : parse_decimal($raw, 0, COST_MAX);
        if ($raw !== '' && $values[$field] === null) {
            $errors[] = "Enter the $name as a plain amount, such as 1500 or 1500.50, or leave it empty.";
        }
    }

    $values += [
        'label' => $label,
        'weekly_litres' => $weeklyLitres,
        'price_per_litre' => $price,
        'product_type_id' => $productTypeId,
    ];

    return [$values, $errors];
}
