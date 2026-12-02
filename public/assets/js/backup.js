// Backup and restore, done in the teacher's browser (see app/Backup/Backup.php for the server side).
(function () {
  'use strict';
  var zip = window.SavionZip;
  var csrf = document.querySelector('input[name="csrf"]').value;
  var labels = JSON.parse(document.getElementById('backup').getAttribute('data-labels'));
  var job = null;

  function say(id, text, kind) {
    var el = document.getElementById(id);
    el.textContent = text;
    el.className = 'progress' + (kind ? ' ' + kind : '');
  }

  function post(path, fields) {
    var form = new FormData();
    form.append('csrf', csrf);
    Object.keys(fields).forEach(function (key) {
      var value = fields[key];
      if (value && value.blob) { form.append(key, value.blob, value.name); } else { form.append(key, value); }
    });
    return fetch(path, { method: 'POST', body: form, credentials: 'same-origin' }).then(function (response) {
      return response.text().then(function (text) {
        var data = null;
        try { data = JSON.parse(text); } catch (e) { data = null; }
        if (data === null) {
          throw new Error(response.status === 413 || /גדול מדי/.test(text)
            ? 'השרת לא קיבל חלק מהגיבוי כי הוא גדול מדי.'
            : 'החיבור לאתר נקטע או שפג תוקף הכניסה. רעננו את הדף, היכנסו שוב ונסו מחדש.');
        }
        if (!response.ok || data.error) { throw new Error(data.error || 'משהו השתבש. נסו שוב.'); }
        return data;
      });
    });
  }

  function getBytes(path) {
    return fetch(path, { credentials: 'same-origin' }).then(function (response) {
      if (!response.ok) { throw new Error('הורדת חלק מהגיבוי נכשלה. רעננו את הדף ונסו שוב.'); }
      return response.arrayBuffer();
    }).then(function (buffer) { return new Uint8Array(buffer); });
  }

  function today() {
    var d = new Date();
    return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
  }

  // --- Backup: content.json plus every stored file, one request at a time (the host limits hits, not time).
  document.getElementById('backup-start').addEventListener('click', function () {
    var button = this;
    button.disabled = true;
    say('backup-status', 'מכינים את הגיבוי…');
    var entries = [];
    getBytes('/admin/backup/content').then(function (bytes) {
      entries.push({ name: 'content.json', data: bytes });
      var content = JSON.parse(new TextDecoder().decode(bytes));
      var files = content.files || [];
      var index = 0;
      function next() {
        if (index >= files.length) { return Promise.resolve(); }
        var file = files[index++];
        say('backup-status', 'מורידים קבצים: ' + index + ' מתוך ' + files.length + '…');
        return getBytes('/admin/backup/file?id=' + encodeURIComponent(file.id)).then(function (data) {
          entries.push({ name: 'files/' + file.stored_name, data: data });
          return next();
        });
      }
      return next();
    }).then(function () {
      var blob = new Blob([zip.write(entries)], { type: 'application/zip' });
      var link = document.createElement('a');
      link.href = URL.createObjectURL(blob);
      link.download = 'savion-science-backup-' + today() + '.zip';
      document.body.appendChild(link);
      link.click();
      setTimeout(function () { URL.revokeObjectURL(link.href); link.remove(); }, 1000);
      var size = blob.size >= 1048576 ? (blob.size / 1048576).toFixed(1) + 'MB' : Math.max(1, Math.round(blob.size / 1024)) + 'KB';
      say('backup-status', 'הגיבוי הורד (' + size + '). שמרו אותו במקום פרטי.', 'good');
    }).catch(function (error) {
      say('backup-status', error.message || 'הגיבוי נכשל. נסו שוב.', 'bad');
    }).then(function () { button.disabled = false; });
  });

  // --- Restore, step 1: read the ZIP here, send it in pieces, and ask the server what would change.
  var preview = document.getElementById('restore-preview');
  document.getElementById('restore-check').addEventListener('click', function () {
    var button = this;
    var input = document.getElementById('file');
    preview.hidden = true;
    if (!input.files || !input.files.length) { say('restore-status', 'בחרו קודם קובץ גיבוי.', 'bad'); return; }
    button.disabled = true;
    say('restore-status', 'קוראים את קובץ הגיבוי…');
    var archive;
    var content;
    input.files[0].arrayBuffer().then(function (buffer) {
      try {
        archive = zip.read(new Uint8Array(buffer));
        content = new TextDecoder('utf-8', { fatal: true }).decode(archive['content.json']);
        JSON.parse(content);
      } catch (e) {
        throw new Error('זה לא קובץ גיבוי של האתר, או שהוא פגום.');
      }
      return post('/admin/restore/start', {});
    }).then(function (started) {
      job = started.job;
      // Pieces small enough for the server; never split a character made of two code units.
      var size = Math.floor(started.chunk / 3);
      var pieces = [];
      for (var at = 0; at < content.length;) {
        var end = Math.min(at + size, content.length);
        var code = content.charCodeAt(end - 1);
        if (end < content.length && code >= 0xD800 && code <= 0xDBFF) { end--; }
        pieces.push(content.slice(at, end));
        at = end;
      }
      var seq = 0;
      function sendPiece() {
        if (seq >= pieces.length) { return Promise.resolve(); }
        say('restore-status', 'שולחים את הגיבוי לבדיקה: ' + (seq + 1) + ' מתוך ' + pieces.length + '…');
        return post('/admin/restore/chunk', { job: job, seq: seq, data: pieces[seq++] }).then(sendPiece);
      }
      return sendPiece();
    }).then(function () {
      var files = (JSON.parse(content).files || []);
      var index = 0;
      function sendFile() {
        if (index >= files.length) { return Promise.resolve(); }
        var file = files[index++];
        var data = archive['files/' + file.stored_name];
        if (!data) { return Promise.reject(new Error('בגיבוי חסר הקובץ "' + file.original_name + '".')); }
        say('restore-status', 'שולחים קבצים: ' + index + ' מתוך ' + files.length + '…');
        return post('/admin/restore/file', { job: job, name: file.stored_name, file: { blob: new Blob([data]), name: file.stored_name } }).then(sendFile);
      }
      return sendFile();
    }).then(function () {
      return post('/admin/restore/preview', { job: job });
    }).then(function (result) {
      if (result.errors.length) { throw new Error(result.errors.join(' ')); }
      if (result.missing.length) { throw new Error('חסרים קבצים בגיבוי: ' + result.missing.slice(0, 5).join(', ')); }
      var body = preview.querySelector('tbody');
      body.textContent = '';
      Object.keys(labels).forEach(function (key) {
        var row = document.createElement('tr');
        [labels[key], result.current[key], result.backup[key]].forEach(function (value, i) {
          var cell = document.createElement(i === 0 ? 'th' : 'td');
          if (i === 0) { cell.scope = 'row'; }
          cell.textContent = String(value);
          row.appendChild(cell);
        });
        body.appendChild(row);
      });
      preview.hidden = false;
      say('restore-status', 'הגיבוי תקין. עדיין לא שונה דבר באתר.', 'good');
      document.getElementById('restore-confirm').focus();
    }).catch(function (error) {
      say('restore-status', error.message || 'הבדיקה נכשלה. נסו שוב.', 'bad');
      if (job) { post('/admin/restore/cancel', { job: job }).catch(function () {}); job = null; }
    }).then(function () { button.disabled = false; });
  });

  // --- Restore, step 2: typed confirmation, then one transaction on the server.
  document.getElementById('restore-apply').addEventListener('click', function () {
    var button = this;
    var confirmText = document.getElementById('restore-confirm').value.trim();
    if (confirmText !== 'שחזור') { say('restore-status', 'כדי לשחזר, כתבו בתיבה את המילה: שחזור', 'bad'); return; }
    button.disabled = true;
    say('restore-status', 'משחזרים…');
    post('/admin/restore/apply', { job: job, confirm: confirmText }).then(function () {
      location.href = '/admin';
    }).catch(function (error) {
      say('restore-status', error.message, 'bad');
      button.disabled = false;
    });
  });

  document.getElementById('restore-cancel').addEventListener('click', function () {
    if (job) { post('/admin/restore/cancel', { job: job }).catch(function () {}); job = null; }
    preview.hidden = true;
    say('restore-status', 'השחזור בוטל. לא שונה דבר.');
  });
})();
