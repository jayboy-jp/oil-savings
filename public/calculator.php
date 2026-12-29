<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$productTypes = product_types();

// ?id=N edits an existing calculation; without it a new one is created.
$id = null;
$existing = null;
if (isset($_GET['id'])) {
    $id = positive_int($_GET['id']);
    $existing = $id === null ? null : find_calculation($id, $user['id']);
    if ($existing === null) {
        not_found();
    }
}

// Editing keeps the percentage the calculation was made with, unless the product type changes.
$percentFor = static fn (int $typeId): float => $existing !== null && (int) $existing['product_type_id'] === $typeId
    ? (float) $existing['saving_percent']
    : (float) $productTypes[$typeId]['saving_percent'];

$fields = ['label', 'weekly_litres', 'price_per_litre', 'product_type_id', 'device_price', 'yearly_filter_cost'];
$errors = [];

if (is_post()) {
    require_csrf();

    $input = array_combine($fields, array_map('post_string', $fields));
    [$values, $errors] = validate_calculation($input, $productTypes);

    if (!$errors) {
        save_calculation($user['id'], $values, $percentFor($values['product_type_id']), $id);
        flash('success', $id === null ? 'Calculation saved.' : 'Calculation updated.');
        redirect('/dashboard.php');
    }
} elseif ($existing !== null) {
    $input = array_combine($fields, array_map(static fn (string $field) => (string) $existing[$field], $fields));
} else {
    $input = array_fill_keys($fields, '');
    $input['product_type_id'] = (string) array_key_first($productTypes);
}

// Fill the result panel on the server too, so it is right before any script runs.
$type = $productTypes[(int) $input['product_type_id']] ?? null;
$weekly = parse_decimal($input['weekly_litres'], LITRES_MIN, LITRES_MAX);
$price = parse_decimal($input['price_per_litre'], PRICE_MIN, PRICE_MAX);
$results = $type && $weekly !== null && $price !== null
    ? calculate_savings($weekly, $price, $percentFor((int) $type['id']))
    : null;
$devicePrice = parse_decimal($input['device_price'], 0, COST_MAX);
$payback = $results
    ? payback_months($results['money_saved'], $devicePrice, parse_decimal($input['yearly_filter_cost'], 0, COST_MAX))
    : null;

$title = $id === null ? 'New calculation' : 'Edit calculation';
render_header($title, 'calculator');
?>
<div class="page-head">
    <div>
        <h1><?= e($title) ?></h1>
        <p>The result updates as you type. Save it to keep it in your list.</p>
    </div>
</div>

<?php render_errors($errors); ?>

<div class="calculator">
    <form class="calculator-inputs" method="post"
          action="/calculator.php<?= $id === null ? '' : '?id=' . $id ?>"
          data-calculator data-weeks="<?= WEEKS_PER_YEAR ?>" data-co2="<?= CO2_KG_PER_LITRE ?>">
        <?= csrf_field() ?>

        <label for="label">Name</label>
        <input type="text" id="label" name="label" value="<?= e($input['label']) ?>" maxlength="100"
               placeholder="e.g. Main kitchen fryers" required>

        <label for="weekly_litres">Oil used per week (litres)</label>
        <input type="text" inputmode="decimal" pattern="\d{1,7}([.,]\d{1,2})?" title="A number such as 80 or 1.85 (a comma works too)" id="weekly_litres" name="weekly_litres"
               value="<?= e($input['weekly_litres']) ?>" data-min="<?= LITRES_MIN ?>" data-max="<?= LITRES_MAX ?>" required>

        <label for="price_per_litre">Oil price per litre (€)</label>
        <input type="text" inputmode="decimal" pattern="\d{1,7}([.,]\d{1,2})?" title="A number such as 80 or 1.85 (a comma works too)" id="price_per_litre" name="price_per_litre"
               value="<?= e($input['price_per_litre']) ?>" data-min="<?= PRICE_MIN ?>" data-max="<?= PRICE_MAX ?>" required>

        <fieldset>
            <legend>What are you mostly frying?</legend>
            <div class="choices">
                <?php foreach ($productTypes as $option): ?>
                    <?php $percent = $percentFor((int) $option['id']); ?>
                    <label class="choice">
                        <input type="radio" name="product_type_id" value="<?= (int) $option['id'] ?>"
                               data-percent="<?= e($percent) ?>"
                               <?= (int) $input['product_type_id'] === (int) $option['id'] ? 'checked' : '' ?> required>
                        <span><?= e($option['name']) ?><small>saves <?= e(format_number($percent)) ?>%</small></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <details<?= $input['device_price'] !== '' || $input['yearly_filter_cost'] !== '' ? ' open' : '' ?>>
            <summary>Payback time (optional)</summary>
            <label for="device_price">Purchase price of the filter unit (€)</label>
            <input type="text" inputmode="decimal" pattern="\d{1,7}([.,]\d{1,2})?" title="A number such as 80 or 1.85 (a comma works too)" id="device_price" name="device_price"
                   value="<?= e($input['device_price']) ?>" data-min="0" data-max="<?= COST_MAX ?>">

            <label for="yearly_filter_cost">Filter inserts per year (€)</label>
            <input type="text" inputmode="decimal" pattern="\d{1,7}([.,]\d{1,2})?" title="A number such as 80 or 1.85 (a comma works too)" id="yearly_filter_cost" name="yearly_filter_cost"
                   value="<?= e($input['yearly_filter_cost']) ?>" data-min="0" data-max="<?= COST_MAX ?>">
        </details>

        <button type="submit" class="button button-green button-block">
            <?= $id === null ? 'Save calculation' : 'Save changes' ?>
        </button>
        <p class="auth-switch"><a href="/dashboard.php">Cancel</a></p>
    </form>

    <section class="calculator-result">
        <h2>Your annual savings with VITO</h2>
        <p class="result-money">
            Money saved per year
            <strong data-out="money_saved" aria-live="polite"><?= $results ? e(format_money($results['money_saved'])) : '–' ?></strong>
        </p>
        <dl class="result-list">
            <dt>Oil you use now</dt>
            <dd data-out="yearly_litres"><?= $results ? e(format_number($results['yearly_litres'])) . ' L' : '–' ?></dd>
            <dt>What that oil costs</dt>
            <dd data-out="yearly_cost"><?= $results ? e(format_money($results['yearly_cost'])) : '–' ?></dd>
            <dt>Oil saved</dt>
            <dd data-out="litres_saved"><?= $results ? e(format_number($results['litres_saved'])) . ' L' : '–' ?></dd>
            <dt>Less CO<sub>2</sub></dt>
            <dd data-out="co2_saved_kg"><?= $results ? e(format_number($results['co2_saved_kg'])) . ' kg' : '–' ?></dd>
            <dt>Payback time</dt>
            <dd data-out="payback"><?= $results ? e(format_payback($payback, $devicePrice)) : '–' ?></dd>
        </dl>
        <p class="result-note">An estimate. It assumes <?= WEEKS_PER_YEAR ?> frying weeks a year and
            <?= e(CO2_KG_PER_LITRE) ?> kg CO<sub>2</sub> per litre of oil.</p>
    </section>
</div>
<?php
render_footer(['/assets/js/calculator.js']);
