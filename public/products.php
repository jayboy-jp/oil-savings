<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

require_login();
$productTypes = product_types();
$categories = products_by_category();

// Worked example shown next to each percentage.
const EXAMPLE_LITRES = 100;
const EXAMPLE_PRICE = 2.00;

// Per category: the section heading, and what the "suits" column means there.
const CATEGORY_LABELS = [
    'Portable filter' => ['Portable filters', 'Suited to'],
    'Mobile filter' => ['Mobile filters', 'Suited to'],
    'Testing device' => ['Testing devices', 'Range'],
    'Accessory' => ['Accessories', 'Details'],
];

render_header('Products & % saved', 'products');
?>
<div class="page-head">
    <div>
        <h1>Products &amp; % saved</h1>
        <p>What filtering saves by product type, and the VITO range.</p>
    </div>
</div>

<section class="card">
    <h2>Oil saved by product type</h2>
    <div class="table-wrap">
        <table class="stack">
            <thead>
                <tr>
                    <th scope="col">Product type</th>
                    <th scope="col" class="num">Oil saved</th>
                    <th scope="col" class="num">Litres saved / year*</th>
                    <th scope="col" class="num">Money saved / year*</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($productTypes as $type): ?>
                <?php $example = calculate_savings(EXAMPLE_LITRES, EXAMPLE_PRICE, (float) $type['saving_percent']); ?>
                <tr>
                    <td><strong><?= e($type['name']) ?></strong><br><small><?= e($type['description']) ?></small></td>
                    <td class="num" data-label="Oil saved"><span class="percent"><?= e(format_number($type['saving_percent'])) ?>%</span></td>
                    <td class="num" data-label="Litres saved / year*"><?= e(format_number($example['litres_saved'])) ?> L</td>
                    <td class="num" data-label="Money saved / year*"><?= e(format_money($example['money_saved'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p><small>*Example for <?= EXAMPLE_LITRES ?> L of oil per week at <?= e(format_money(EXAMPLE_PRICE)) ?> per litre.</small></p>
</section>

<?php foreach ($categories as $category => $products): ?>
    <h2><?= e(CATEGORY_LABELS[$category][0]) ?></h2>
    <div class="product-grid card">
        <?php foreach ($products as $product): ?>
            <article class="product">
                <span class="tag"><?= e($product['category']) ?></span>
                <h3><?= e($product['name']) ?></h3>
                <p><?= e($product['description']) ?></p>
                <dl>
                    <?php if ($product['filtration_lpm'] !== null): ?>
                        <dt>Filtration</dt>
                        <dd>up to <?= (int) $product['filtration_lpm'] ?> L/min</dd>
                    <?php endif; ?>
                    <?php if ($product['suits'] !== ''): ?>
                        <dt><?= e(CATEGORY_LABELS[$category][1]) ?></dt>
                        <dd><?= e($product['suits']) ?></dd>
                    <?php endif; ?>
                </dl>
            </article>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<p><small>Percentages and model data as published on <a href="https://vito.ag/en-int/products" rel="noopener">vito.ag</a>, December 2026.</small></p>
<?php
render_footer();
