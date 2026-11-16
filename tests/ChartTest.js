'use strict';
// Palaist: node tests/ChartTest.js
const assert = require('assert');
const { renderPriceChart } = require('../public/assets/js/chart.js');

const two = renderPriceChart([
  { name: 'Dateks', points: [{ at: '2026-08-10 12:00:00', price: 380 }, { at: '2026-11-09 12:00:00', price: 349.9 }] },
  { name: '1a.lv', points: [{ at: '2026-08-10 12:00:00', price: 399 }, { at: '2026-11-09 12:00:00', price: 359.99 }] },
]);
assert.strictEqual((two.match(/<polyline/g) || []).length, 2, 'two series -> two polylines');
assert.ok(two.includes('349,90'), 'prices use decimal comma');

assert.ok(renderPriceChart([]).includes('Nav datu'), 'empty -> Nav datu');
assert.ok(renderPriceChart([{ name: 'X', points: [] }]).includes('Nav datu'), 'series without points -> Nav datu');

const one = renderPriceChart([{ name: 'X', points: [{ at: '2026-11-09 12:00:00', price: 100 }] }]);
assert.ok(one.includes('<circle'), 'single point -> circle, no crash');

const evil = renderPriceChart([{ name: '<script>', points: [{ at: '2026-11-09 12:00:00', price: 1 }, { at: '2026-11-10 12:00:00', price: 2 }] }]);
assert.ok(!evil.includes('<script>'), 'series names are escaped');

console.log('chart tests passed');
