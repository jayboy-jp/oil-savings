<?php

declare(strict_types=1);

// Unit tests for src/calculator.php. Needs no database:
//   docker compose run --rm --no-deps -v "$PWD:/app:ro" web php /app/tests/calculator_test.php

require __DIR__ . '/../src/calculator.php';

$cases = json_decode((string) file_get_contents(__DIR__ . '/cases.json'), true, flags: JSON_THROW_ON_ERROR);
$failures = 0;
$count = 0;

function check(string $name, mixed $expected, mixed $actual): void
{
    global $failures, $count;
    $count++;

    // Compare numbers by value: JSON gives ints where PHP returns floats.
    $normalise = static fn (mixed $v) => is_int($v) || is_float($v) ? round((float) $v, 2) : $v;
    $expected = is_array($expected) ? array_map($normalise, $expected) : $normalise($expected);
    $actual = is_array($actual) ? array_map($normalise, $actual) : $normalise($actual);

    if ($expected !== $actual) {
        $failures++;
        echo "FAIL $name\n  expected " . var_export($expected, true) . "\n  got      " . var_export($actual, true) . "\n";
    }
}

foreach ($cases['savings'] as $case) {
    check($case['name'], $case['expect'], calculate_savings(...array_map('floatval', $case['input'])));
}

foreach ($cases['payback'] as $case) {
    $input = array_map(static fn ($v) => $v === null ? null : (float) $v, $case['input']);
    check($case['name'], $case['expect'], payback_months(...$input));
}

check('parses a dot decimal', 1.85, parse_decimal('1.85', 0.1, 100));
check('parses a comma decimal', 1.85, parse_decimal(' 1,85 ', 0.1, 100));
foreach (['', 'abc', '-5', '1e3', '1.234', '1,000.50', "5\n\n6", '101'] as $bad) {
    check('rejects ' . json_encode($bad), null, parse_decimal($bad, 0.1, 100));
}

$types = [1 => ['id' => 1]];
[$values, $errors] = validate_calculation(
    ['label' => ' Fryer ', 'weekly_litres' => '80', 'price_per_litre' => '2', 'product_type_id' => '1'],
    $types
);
check('accepts a minimal form', [], $errors);
check('trims the name', 'Fryer', $values['label']);
check('empty optional cost is null', null, $values['device_price']);

[, $errors] = validate_calculation(
    ['label' => '', 'weekly_litres' => '0', 'price_per_litre' => '1000', 'product_type_id' => '9', 'device_price' => 'x'],
    $types
);
check('reports every invalid field', 5, count($errors));

echo $failures === 0 ? "OK: $count checks passed\n" : "$failures of $count checks failed\n";
exit($failures === 0 ? 0 : 1);
