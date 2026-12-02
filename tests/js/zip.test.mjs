// Run with: node --test 'tests/js/*.test.mjs'
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const zip = require('../../public/assets/js/zip.js');
const bytes = (text) => new TextEncoder().encode(text);

test('round trip keeps names and bytes', () => {
  const png = new Uint8Array([0x89, 0x50, 0x4e, 0x47, 0, 1, 2, 255]);
  const out = zip.read(zip.write([
    { name: 'content.json', data: bytes('{"title":"התא H₂O"}') },
    { name: 'files/0123456789abcdef0123456789abcdef.png', data: png },
    { name: 'empty.txt', data: new Uint8Array(0) },
  ]));
  assert.deepEqual(Object.keys(out), ['content.json', 'files/0123456789abcdef0123456789abcdef.png', 'empty.txt']);
  assert.equal(new TextDecoder().decode(out['content.json']), '{"title":"התא H₂O"}');
  assert.deepEqual([...out['files/0123456789abcdef0123456789abcdef.png']], [...png]);
});

test('crc32 matches the standard check value', () => {
  assert.equal(zip.crc32(bytes('123456789')), 0xCBF43926);
});

test('a changed byte is caught by the checksum', () => {
  const archive = zip.write([{ name: 'content.json', data: bytes('{"a":1}') }]);
  archive[30 + 'content.json'.length + 2] ^= 1;
  assert.throws(() => zip.read(archive), /checksum/);
});

test('cut-off and random files are refused', () => {
  const archive = zip.write([{ name: 'content.json', data: bytes('{"a":1}') }]);
  assert.throws(() => zip.read(archive.subarray(0, archive.length - 5)));
  assert.throws(() => zip.read(new Uint8Array(100)));
  assert.throws(() => zip.read(bytes('PK not really')));
});

test('unsafe names are refused', () => {
  for (const name of ['../evil.php', '/etc/passwd', 'files/a b.png', 'files\\x.png']) {
    assert.throws(() => zip.read(zip.write([{ name, data: bytes('x') }])), /bad name/, name);
  }
});

test('duplicate names are refused', () => {
  assert.throws(() => zip.read(zip.write([{ name: 'a.txt', data: bytes('1') }, { name: 'a.txt', data: bytes('2') }])), /bad name/);
});

test('compressed entries are refused', () => {
  const archive = zip.write([{ name: 'a.txt', data: bytes('x') }]);
  const view = new DataView(archive.buffer);
  const central = view.getUint32(archive.length - 22 + 16, true);
  view.setUint16(central + 10, 8, true);
  assert.throws(() => zip.read(archive), /compressed/);
});

test('an entry pointing past the data is refused', () => {
  const archive = zip.write([{ name: 'a.txt', data: bytes('x') }]);
  const view = new DataView(archive.buffer);
  const central = view.getUint32(archive.length - 22 + 16, true);
  view.setUint32(central + 42, 999999, true);
  assert.throws(() => zip.read(archive), /local header/);
});

test('too many entries are refused', () => {
  const entries = Array.from({ length: 5 }, (_, i) => ({ name: `f${i}.txt`, data: bytes('x') }));
  assert.throws(() => zip.read(zip.write(entries), { maxEntries: 3 }), /directory/);
});
