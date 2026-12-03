// Every text/background pair used by public/assets/css/app.css must meet WCAG 2.2 AA:
// 4.5:1 for text, 3:1 for borders and other parts of controls. Colours are read from the file's :root,
// so changing a token re-checks every pair that uses it. Add a pair here when you add a combination.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const css = readFileSync(new URL('../../public/assets/css/app.css', import.meta.url), 'utf8');
const root = css.slice(css.indexOf(':root {'), css.indexOf('}', css.indexOf(':root {')));
const token = Object.fromEntries([...root.matchAll(/--([\w-]+):\s*(#[0-9a-fA-F]{6})/g)].map((m) => [m[1], m[2]]));
const color = (name) => (name.startsWith('#') ? name : token[name]);

function luminance(hex) {
  const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
    .map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}
function ratio(a, b) {
  const [hi, lo] = [luminance(color(a)), luminance(color(b))].sort((x, y) => y - x);
  return (hi + 0.05) / (lo + 0.05);
}

const stickers = ['sky', 'mint', 'lilac', 'pink', 'lemon', 'peach'];
const text = [
  ...['paper', 'card', 'yellow', 'yellow-soft', 'danger-soft', ...stickers].map((bg) => ['ink', bg]),
  ...['paper', 'card', 'yellow-soft', ...stickers].map((bg) => ['muted', bg]),
  ['pen', 'paper'], ['pen', 'card'], ['pen', 'yellow-soft'],
  ['danger', 'card'], ['danger', 'danger-soft'], ['#FFFFFF', 'danger'],
  ['#FFFFFF', 'ink'], ['yellow', 'ink'], ['stamp', 'card'], ['good', 'card'],
];
const parts = [['ink', 'paper'], ['ink', 'card'], ['pen', 'paper'], ['danger', 'card']];

test('all tokens used by the pairs exist', () => {
  for (const [a, b] of [...text, ...parts]) {
    assert.ok(color(a) && color(b), `missing token: ${a} or ${b}`);
  }
});

for (const [a, b] of text) {
  test(`text ${a} on ${b} is at least 4.5:1`, () => {
    assert.ok(ratio(a, b) >= 4.5, `${a} on ${b}: ${ratio(a, b).toFixed(2)}:1`);
  });
}
for (const [a, b] of parts) {
  test(`control edge ${a} on ${b} is at least 3:1`, () => {
    assert.ok(ratio(a, b) >= 3, `${a} on ${b}: ${ratio(a, b).toFixed(2)}:1`);
  });
}
