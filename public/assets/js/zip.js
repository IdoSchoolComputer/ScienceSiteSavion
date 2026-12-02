// Minimal ZIP writer and reader for site backups. Entries are stored (not compressed): images, PDFs and
// games compress poorly anyway, and this keeps the code small and easy to check.
// Works in browsers (window.SavionZip) and in Node for the tests (module.exports).
(function (root) {
  'use strict';

  var CRC_TABLE = (function () {
    var table = new Uint32Array(256);
    for (var n = 0; n < 256; n++) {
      var c = n;
      for (var k = 0; k < 8; k++) { c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1; }
      table[n] = c >>> 0;
    }
    return table;
  })();

  function crc32(bytes) {
    var crc = 0xFFFFFFFF;
    for (var i = 0; i < bytes.length; i++) { crc = CRC_TABLE[(crc ^ bytes[i]) & 0xFF] ^ (crc >>> 8); }
    return (crc ^ 0xFFFFFFFF) >>> 0;
  }

  function utf8(text) { return new TextEncoder().encode(text); }

  function dosDateTime(date) {
    var time = (date.getHours() << 11) | (date.getMinutes() << 5) | Math.floor(date.getSeconds() / 2);
    var day = ((Math.max(date.getFullYear(), 1980) - 1980) << 9) | ((date.getMonth() + 1) << 5) | date.getDate();
    return [time, day];
  }

  /** @param {{name: string, data: Uint8Array}[]} entries @returns {Uint8Array} */
  function write(entries, date) {
    var stamp = dosDateTime(date || new Date());
    var parts = [];
    var central = [];
    var offset = 0;
    entries.forEach(function (entry) {
      var name = utf8(entry.name);
      var data = entry.data;
      var crc = crc32(data);
      var local = new DataView(new ArrayBuffer(30));
      local.setUint32(0, 0x04034B50, true);
      local.setUint16(4, 20, true);
      local.setUint16(6, 0x0800, true); // names are UTF-8
      local.setUint16(8, 0, true);      // stored
      local.setUint16(10, stamp[0], true);
      local.setUint16(12, stamp[1], true);
      local.setUint32(14, crc, true);
      local.setUint32(18, data.length, true);
      local.setUint32(22, data.length, true);
      local.setUint16(26, name.length, true);
      local.setUint16(28, 0, true);
      parts.push(new Uint8Array(local.buffer), name, data);

      var head = new DataView(new ArrayBuffer(46));
      head.setUint32(0, 0x02014B50, true);
      head.setUint16(4, 20, true);
      head.setUint16(6, 20, true);
      head.setUint16(8, 0x0800, true);
      head.setUint16(10, 0, true);
      head.setUint16(12, stamp[0], true);
      head.setUint16(14, stamp[1], true);
      head.setUint32(16, crc, true);
      head.setUint32(20, data.length, true);
      head.setUint32(24, data.length, true);
      head.setUint16(28, name.length, true);
      head.setUint32(42, offset, true);
      central.push(new Uint8Array(head.buffer), name);
      offset += 30 + name.length + data.length;
    });
    var centralSize = central.reduce(function (sum, part) { return sum + part.length; }, 0);
    var end = new DataView(new ArrayBuffer(22));
    end.setUint32(0, 0x06054B50, true);
    end.setUint16(8, entries.length, true);
    end.setUint16(10, entries.length, true);
    end.setUint32(12, centralSize, true);
    end.setUint32(16, offset, true);
    var all = parts.concat(central, [new Uint8Array(end.buffer)]);
    var out = new Uint8Array(offset + centralSize + 22);
    var at = 0;
    all.forEach(function (part) { out.set(part, at); at += part.length; });
    return out;
  }

  function fail(message) { var error = new Error(message); error.zip = true; throw error; }

  /**
   * Reads a ZIP made by write(). Refuses anything else: compressed entries, unsafe names, broken offsets
   * or checksums. @returns {Object<string, Uint8Array>}
   */
  function read(bytes, limits) {
    limits = limits || {};
    var maxEntries = limits.maxEntries || 5000;
    if (!(bytes instanceof Uint8Array) || bytes.length < 22) { fail('not a zip'); }
    var view = new DataView(bytes.buffer, bytes.byteOffset, bytes.byteLength);
    var endAt = -1;
    for (var i = bytes.length - 22; i >= Math.max(0, bytes.length - 22 - 65535); i--) {
      if (view.getUint32(i, true) === 0x06054B50) { endAt = i; break; }
    }
    if (endAt < 0) { fail('no end record'); }
    var count = view.getUint16(endAt + 10, true);
    var centralSize = view.getUint32(endAt + 12, true);
    var centralAt = view.getUint32(endAt + 16, true);
    if (count > maxEntries || centralAt + centralSize > endAt) { fail('bad directory'); }
    var decoder = new TextDecoder('utf-8', { fatal: true });
    var files = Object.create(null);
    var at = centralAt;
    for (var n = 0; n < count; n++) {
      if (at + 46 > endAt || view.getUint32(at, true) !== 0x02014B50) { fail('bad entry'); }
      var method = view.getUint16(at + 10, true);
      var crc = view.getUint32(at + 16, true);
      var size = view.getUint32(at + 20, true);
      var stored = view.getUint32(at + 24, true);
      var nameLength = view.getUint16(at + 28, true);
      var extra = view.getUint16(at + 30, true);
      var comment = view.getUint16(at + 32, true);
      var offset = view.getUint32(at + 42, true);
      if (at + 46 + nameLength > endAt) { fail('bad name'); }
      var name = decoder.decode(bytes.subarray(at + 46, at + 46 + nameLength));
      if (method !== 0 || size !== stored) { fail('compressed'); }
      if (!/^[A-Za-z0-9._\/-]{1,200}$/.test(name) || name.indexOf('..') >= 0 || name.charAt(0) === '/' || name in files) { fail('bad name'); }
      if (offset + 30 > centralAt || view.getUint32(offset, true) !== 0x04034B50) { fail('bad local header'); }
      var dataAt = offset + 30 + view.getUint16(offset + 26, true) + view.getUint16(offset + 28, true);
      if (dataAt + size > centralAt) { fail('bad size'); }
      var data = bytes.subarray(dataAt, dataAt + size);
      if (crc32(data) !== crc) { fail('bad checksum'); }
      files[name] = data;
      at += 46 + nameLength + extra + comment;
    }
    return files;
  }

  var api = { write: write, read: read, crc32: crc32 };
  if (typeof module === 'object' && module.exports) { module.exports = api; } else { root.SavionZip = api; }
})(typeof self !== 'undefined' ? self : this);
