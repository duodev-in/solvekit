import test from 'node:test';
import assert from 'node:assert/strict';
import { normalise, prepare, rank } from '../search-rank.js';

const index = {
    sections: ['Health', 'Finance', 'Math'],
    categories: [['BMI', 0, '/health/bmi'], ['Mortgage and real estate', 1, '/finance/mortgage-and-real-estate'], ['Percentages', 2, '/math/percentages']],
    tools: [
        ['BMI Calculator for Kids', 'CDC BMI-for-age percentile', 'bmi-calculator-for-kids', 0],
        ['BMI Calculator – Body Mass Index', 'BMI, category and healthy range', 'bmi-calculator-body-mass-index', 0],
        ['Mortgage Calculator', 'Monthly payment with taxes, insurance and PMI', 'mortgage-calculator', 1],
        ['Mortgage Calculator with Taxes and Insurance', 'PITI with HOA and PMI', 'mortgage-calculator-with-taxes-and-insurance', 1],
        ['Percentage Calculator', 'Part, percent or whole', 'percentage-calculator', 2],
        ['Rent vs Buy Calculator', 'Compare renting with a mortgage', 'rent-vs-buy-calculator', 1],
    ],
};
const tools = prepare(index);
const titles = (query, limit) => rank(tools, query, limit).map((tool) => tool.title);

test('normalise lower-cases, strips accents and punctuation', () => {
    assert.equal(normalise('  Réaumur – °Ré  '), 'reaumur re');
    assert.equal(normalise('p-value'), 'p value');
});

test('an empty query returns nothing', () => {
    assert.deepEqual(rank(tools, '   '), []);
});

test('the general tool ranks before its longer variants', () => {
    assert.deepEqual(titles('mortgage calculator').slice(0, 2), ['Mortgage Calculator', 'Mortgage Calculator with Taxes and Insurance']);
});

test('title matches rank before description matches', () => {
    const results = titles('mortgage');

    assert.equal(results[0], 'Mortgage Calculator');
    assert.equal(results.at(-1), 'Rent vs Buy Calculator');
});

test('every word typed must match somewhere', () => {
    assert.deepEqual(titles('bmi kids'), ['BMI Calculator for Kids']);
    assert.deepEqual(titles('bmi mortgage'), []);
});

test('a word matches by prefix and by section or category', () => {
    assert.deepEqual(titles('percent'), ['Percentage Calculator', 'BMI Calculator for Kids']);
    assert.equal(titles('health').length, 2);
});

test('results carry their section, category and path, and respect the limit', () => {
    const [first] = rank(tools, 'bmi', 1);

    assert.equal(rank(tools, 'calculator', 3).length, 3);
    assert.equal(first.section, 'Health');
    assert.equal(first.category, 'BMI');
    assert.equal(first.path, '/health/bmi/bmi-calculator-body-mass-index');
});

test('a bare topic finds the general tool before its variants', () => {
    assert.deepEqual(titles('bmi'), ['BMI Calculator – Body Mass Index', 'BMI Calculator for Kids']);
    assert.equal(titles('mortgage')[0], 'Mortgage Calculator');
});
