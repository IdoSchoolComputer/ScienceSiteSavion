// Runs one HTML game inside a sandboxed frame (scripts and downloads only: no network, no site access).
// Progress lives in this page's localStorage; the game sees a replacement store and sends only writes.
(function () {
  'use strict';
  var data = JSON.parse(document.getElementById('game-data').textContent);
  var frame = document.getElementById('game');
  var notice = document.getElementById('notice');
  var storeName = 'savion:' + data.key;
  var MAX_VALUE = 1500000, MAX_TOTAL = 3000000, MAX_KEY = 200;
  var saved = {};
  var memoryOnly = false;

  try {
    var raw = window.localStorage.getItem(storeName);
    saved = raw ? JSON.parse(raw) : {};
    if (!saved || typeof saved !== 'object' || Array.isArray(saved)) { saved = {}; }
  } catch (e) { saved = {}; memoryOnly = true; }

  function persist() {
    if (memoryOnly) { return; }
    try { window.localStorage.setItem(storeName, JSON.stringify(saved)); } catch (e) { memoryOnly = true; }
  }

  function total() {
    var n = 0;
    for (var k in saved) { if (Object.prototype.hasOwnProperty.call(saved, k)) { n += k.length + saved[k].length; } }
    return n;
  }

  // Runs inside the game, before any game script: replaces localStorage, sessionStorage and alert().
  function gameSide(initial) {
    function make(persistent) {
      var m = Object.create(null);
      if (persistent) { for (var k in initial) { m[k] = initial[k]; } }
      var send = function (msg) { if (persistent) { msg.savion = 1; parent.postMessage(msg, '*'); } };
      return {
        get length() { return Object.keys(m).length; },
        key: function (i) { var ks = Object.keys(m); return i >= 0 && i < ks.length ? ks[i] : null; },
        getItem: function (k) { k = String(k); return k in m ? m[k] : null; },
        setItem: function (k, v) { k = String(k); v = String(v); m[k] = v; send({ op: 'set', k: k, v: v }); },
        removeItem: function (k) { k = String(k); delete m[k]; send({ op: 'del', k: k }); },
        clear: function () { m = Object.create(null); send({ op: 'clear' }); }
      };
    }
    function define(name, value) {
      try { Object.defineProperty(window, name, { value: value, configurable: true }); } catch (e) {}
    }
    define('localStorage', make(true));
    define('sessionStorage', make(false));
    function toast(text) {
      var show = function () {
        var box = document.createElement('div');
        box.setAttribute('role', 'alert');
        box.style.cssText = 'position:fixed;left:1rem;right:1rem;bottom:1rem;z-index:2147483647;background:#1f1f1c;color:#fff;padding:.9rem 1.1rem;border-radius:.6rem;font:600 1rem system-ui,sans-serif;text-align:center;box-shadow:0 .4rem 1.2rem rgba(0,0,0,.35)';
        box.textContent = String(text);
        document.body.appendChild(box);
        setTimeout(function () { box.remove(); }, 4500);
      };
      if (document.body) { show(); } else { document.addEventListener('DOMContentLoaded', show); }
    }
    function report() {
      var de = document.documentElement, body = document.body;
      if (!body) { return; }
      var h = de.scrollHeight > de.clientHeight ? de.scrollHeight : Math.ceil(body.getBoundingClientRect().height + body.offsetTop);
      parent.postMessage({ savion: 1, op: 'height', h: h + 4 }, '*');
    }
    document.addEventListener('DOMContentLoaded', function () {
      report();
      if (window.ResizeObserver) { var ro = new ResizeObserver(report); ro.observe(document.body); ro.observe(document.documentElement); }
    });
    window.addEventListener('load', report);
    window.alert = toast;
    window.confirm = function () { return false; };
    window.prompt = function () { return null; };
  }

  function shim(initial) {
    var json = JSON.stringify(initial).replace(/</g, '\\u003c');
    return '(' + gameSide.toString() + ')(' + json + ');';
  }

  var CSP = "default-src 'none'; script-src 'unsafe-inline' 'unsafe-eval'; style-src 'unsafe-inline'; img-src data: blob:; media-src data: blob:; font-src data:";

  function build() {
    var head = '<meta http-equiv="Content-Security-Policy" content="' + CSP + '"><script>' + shim(saved) + '<\/script>';
    var html = data.html;
    var doctype = html.match(/^\s*<!doctype[^>]*>/i);
    return doctype ? doctype[0] + head + html.slice(doctype[0].length) : head + html;
  }

  var embedded = window.parent !== window;
  if (embedded) { document.documentElement.classList.add('embedded'); }
  var lastHeight = 0;

  function relayHeight() {
    if (!embedded) { return; }
    var h = Math.ceil(document.body.getBoundingClientRect().height);
    if (h !== lastHeight) { lastHeight = h; window.parent.postMessage({ savionHeight: h }, location.origin); }
  }

  window.addEventListener('message', function (event) {
    if (event.origin === location.origin && event.source === window.parent && event.data && typeof event.data.savionFs === 'boolean') {
      document.documentElement.classList.toggle('fs', event.data.savionFs);
    }
  });

  var loads = 0;
  frame.addEventListener('load', function () {
    loads += 1;
    if (loads > 1) {
      // The game tried to navigate its frame somewhere else: stop it.
      frame.remove();
      notice.textContent = 'המשחק ניסה לעבור לדף אחר ולכן נעצר. אפשר ללחוץ "התחלה מחדש".';
      notice.hidden = false;
    }
  });

  function start() {
    notice.hidden = true;
    loads = 0;
    if (!frame.isConnected) { document.body.appendChild(frame); }
    frame.srcdoc = build();
  }

  window.addEventListener('message', function (event) {
    if (event.source !== frame.contentWindow) { return; }
    var msg = event.data;
    if (!msg || msg.savion !== 1) { return; }
    if (msg.op === 'height') {
      var h = Number(msg.h);
      if (embedded && isFinite(h)) {
        frame.style.flex = 'none';
        frame.style.height = Math.min(Math.max(Math.round(h), 320), 12000) + 'px';
        relayHeight();
      }
      return;
    }    if (msg.op === 'set' && typeof msg.k === 'string' && typeof msg.v === 'string') {
      if (msg.k.length > MAX_KEY || msg.v.length > MAX_VALUE) { return; }
      var previous = saved[msg.k];
      saved[msg.k] = msg.v;
      if (total() > MAX_TOTAL) {
        if (previous === undefined) { delete saved[msg.k]; } else { saved[msg.k] = previous; }
        return;
      }
      persist();
    } else if (msg.op === 'del' && typeof msg.k === 'string') {
      delete saved[msg.k];
      persist();
    } else if (msg.op === 'clear') {
      saved = {};
      persist();
    }
  });

  document.getElementById('restart').addEventListener('click', start);
  var full = document.getElementById('full');
  if (!embedded && document.documentElement.requestFullscreen) {
    full.hidden = false;
    full.addEventListener('click', function () {
      if (document.fullscreenElement) { document.exitFullscreen(); } else { document.documentElement.requestFullscreen().catch(function () {}); }
    });
  }
  if (window.ResizeObserver && embedded) { new ResizeObserver(relayHeight).observe(document.body); }
  start();
})();
