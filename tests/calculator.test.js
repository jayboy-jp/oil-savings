// Checks the browser preview against the same cases as the PHP code, so the two
// cannot drift apart. Run from the project root with: node --test
'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');
const { calculateSavings, paybackMonths } = require('../public/assets/js/calculator.js');
const cases = require('./cases.json');

// Same constants the PHP page hands to the script.
const WEEKS = 52;
const CO2 = 0.25;

for (const { name, input, expect } of cases.savings) {
    test(`savings: ${name}`, () => {
        assert.deepEqual(calculateSavings(...input, WEEKS, CO2), expect);
    });
}

for (const { name, input, expect } of cases.payback) {
    test(`payback: ${name}`, () => {
        assert.equal(paybackMonths(...input), expect);
    });
}
