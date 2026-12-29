<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$calculations = list_calculations($user['id']);
$totals = total_savings($calculations);

render_header('My savings', 'dashboard');
?>
<div class="page-head">
    <div>
        <h1>My savings</h1>
        <p><?= $user['company'] !== null ? e($user['company']) . ' · ' : '' ?>Yearly totals across your saved calculations.</p>
    </div>
    <a class="button button-green" href="/calculator.php">+ New calculation</a>
</div>

<section class="stats" aria-label="Totals per year">
    <div class="stat stat-primary">Money saved per year<strong><?= e(format_money($totals['money_saved'])) ?></strong></div>
    <div class="stat">Oil saved per year<strong><?= e(format_number($totals['litres_saved'])) ?> L</strong></div>
    <div class="stat">Less CO<sub>2</sub> per year<strong><?= e(format_number($totals['co2_saved_kg'])) ?> kg</strong></div>
</section>

<section class="card">
    <h2>Calculations (<?= count($calculations) ?>)</h2>

    <?php if (!$calculations): ?>
        <div class="empty">
            <p>You have no calculations yet.</p>
            <a class="button" href="/calculator.php">Add your first calculation</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="stack">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Usage</th>
                        <th scope="col" class="num">% saved</th>
                        <th scope="col" class="num">Oil saved / year</th>
                        <th scope="col" class="num">CO<sub>2</sub> / year</th>
                        <th scope="col" class="num">Money saved / year</th>
                        <th scope="col" class="num">Payback</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($calculations as $calculation): ?>
                    <?php
                    $payback = payback_months(
                        (float) $calculation['money_saved'],
                        $calculation['device_price'] === null ? null : (float) $calculation['device_price'],
                        $calculation['yearly_filter_cost'] === null ? null : (float) $calculation['yearly_filter_cost']
                    );
                    ?>
                    <tr>
                        <td><strong><?= e($calculation['label']) ?></strong><br><small><?= e($calculation['product_type']) ?></small></td>
                        <td class="usage" data-label="Usage"><span><?= e(format_number($calculation['weekly_litres'])) ?> L / week<br><small>at <?= e(format_money($calculation['price_per_litre'])) ?> per L</small></span></td>
                        <td class="num" data-label="% saved"><span class="percent"><?= e(format_number($calculation['saving_percent'])) ?>%</span></td>
                        <td class="num" data-label="Oil saved / year"><?= e(format_number($calculation['litres_saved'])) ?> L</td>
                        <td class="num" data-label="CO₂ / year"><?= e(format_number($calculation['co2_saved_kg'])) ?> kg</td>
                        <td class="num" data-label="Money saved / year"><strong><?= e(format_money($calculation['money_saved'])) ?></strong></td>
                        <td class="num" data-label="Payback"><?= e(format_payback($payback, (float) $calculation['device_price'])) ?></td>
                        <td>
                            <div class="actions">
                                <a class="button button-outline button-small" href="/calculator.php?id=<?= (int) $calculation['id'] ?>" aria-label="Edit <?= e($calculation['label']) ?>">Edit</a>
                                <form method="post" action="/calculation-delete.php" data-confirm="Delete “<?= e($calculation['label']) ?>”?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $calculation['id'] ?>">
                                    <button type="submit" class="button button-danger button-small" aria-label="Delete <?= e($calculation['label']) ?>">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
render_footer();
