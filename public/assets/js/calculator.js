// Live preview for the calculator form. The arithmetic mirrors calculate_savings()
// and payback_months() in src/calculator.php. The server calculates everything
// again when the form is saved, so these numbers are only a preview.
(function () {
    'use strict';

    // Whole-number division that rounds halves up, exact for the sizes used here.
    function divide(value, by) {
        var shifted = value + by / 2;
        return (shifted - shifted % by) / by;
    }

    function calculateSavings(weeklyLitres, pricePerLitre, savingPercent, weeksPerYear, co2KgPerLitre) {
        var litres = Math.round(weeklyLitres * 100);
        var price = Math.round(pricePerLitre * 100);
        var percent = Math.round(savingPercent * 100);
        var co2 = Math.round(co2KgPerLitre * 100);

        var yearly = litres * weeksPerYear;     // litres x 100
        var saved = yearly * percent;           // litres saved x 1,000,000

        return {
            yearly_litres: yearly / 100,
            yearly_cost: divide(yearly * price, 100) / 100,
            litres_saved: divide(saved, 10000) / 100,
            money_saved: divide(saved * price, 1000000) / 100,
            co2_saved_kg: divide(saved * co2, 1000000) / 100
        };
    }

    function paybackMonths(moneySaved, devicePrice, yearlyFilterCost) {
        var netSaving = moneySaved - (yearlyFilterCost || 0);
        if (!devicePrice || devicePrice <= 0 || netSaving <= 0) {
            return null;
        }
        return Math.floor(devicePrice / netSaving * 12 * 10 + 0.5) / 10;
    }

    // Lets the tests run this arithmetic in Node.
    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { calculateSavings: calculateSavings, paybackMonths: paybackMonths };
        return;
    }

    var form = document.querySelector('[data-calculator]');
    if (!form) {
        return;
    }

    var amount = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    var plain = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
    var formats = {
        money_saved: function (value) { return '€' + amount.format(value); },
        yearly_cost: function (value) { return '€' + amount.format(value); },
        yearly_litres: function (value) { return plain.format(value) + ' L'; },
        litres_saved: function (value) { return plain.format(value) + ' L'; },
        co2_saved_kg: function (value) { return plain.format(value) + ' kg'; }
    };

    // Same rules as parse_decimal() on the server: digits, up to two decimals,
    // dot or comma, within the field's limits.
    function positive(name) {
        var input = form.elements[name];
        var text = input.value.trim().replace(',', '.');
        if (!/^\d{1,7}(\.\d{1,2})?$/.test(text)) {
            return null;
        }
        var number = Number(text);
        return number > 0 && number >= Number(input.dataset.min) && number <= Number(input.dataset.max) ? number : null;
    }

    function show(name, text) {
        document.querySelector('[data-out="' + name + '"]').textContent = text;
    }

    function update() {
        var weekly = positive('weekly_litres');
        var price = positive('price_per_litre');
        var type = form.querySelector('input[name="product_type_id"]:checked');
        var results = null;

        if (weekly !== null && price !== null && type) {
            results = calculateSavings(
                weekly, price, Number(type.dataset.percent),
                Number(form.dataset.weeks), Number(form.dataset.co2)
            );
        }

        Object.keys(formats).forEach(function (name) {
            show(name, results ? formats[name](results[name]) : '–');
        });

        var devicePrice = positive('device_price');
        var payback = results ? paybackMonths(results.money_saved, devicePrice, positive('yearly_filter_cost')) : null;
        if (payback !== null) {
            show('payback', plain.format(payback) + ' months');
        } else {
            show('payback', results && devicePrice !== null ? 'Not recovered' : '–');
        }
    }

    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
})();
