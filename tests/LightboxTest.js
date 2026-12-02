'use strict';
// Palaist: node tests/LightboxTest.js
const assert = require('assert');
const { wrapIndex, parseGallery, zoomTarget } = require('../public/assets/js/lightbox.js');

assert.strictEqual(wrapIndex(0, 3), 0);
assert.strictEqual(wrapIndex(3, 3), 0, 'forward past the end wraps to the start');
assert.strictEqual(wrapIndex(-1, 3), 2, 'back before the start wraps to the end');
assert.strictEqual(wrapIndex(5, 0), 0, 'empty list is safe');

assert.deepStrictEqual(parseGallery('["a.jpg","b.jpg"]', 'b.jpg'), { list: ['a.jpg', 'b.jpg'], index: 1 });
assert.deepStrictEqual(parseGallery(undefined, 'x.jpg'), { list: ['x.jpg'], index: 0 }, 'no gallery -> just this picture');
assert.deepStrictEqual(parseGallery('{nav json', 'x.jpg'), { list: ['x.jpg'], index: 0 }, 'broken JSON is safe');
assert.deepStrictEqual(parseGallery('["a.jpg",5,null,"b.jpg"]', 'a.jpg'), { list: ['a.jpg', 'b.jpg'], index: 0 }, 'non-strings are dropped');
assert.deepStrictEqual(parseGallery('["a.jpg","b.jpg"]', 'other.jpg'), { list: ['other.jpg'], index: 0 }, 'unknown current picture falls back to itself');

assert.strictEqual(zoomTarget(3000, 1400), 3000, 'a picture larger than 1.5x the stage zooms to its real size');
assert.strictEqual(zoomTarget(2000, 1400), 2100, 'otherwise at least 1.5x the stage width');
assert.strictEqual(zoomTarget(800, 1400), 2100, 'small picture still zooms in 1.5x of the stage');
assert.strictEqual(zoomTarget(undefined, 1000), 1500, 'unknown natural width is safe');

console.log('lightbox tests passed');
