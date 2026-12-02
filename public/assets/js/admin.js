// Admin helpers: copy buttons for Gemini prompts, and option menus that update the prompt by themselves.
(function () {
  'use strict';

  function fallbackCopy(field) {
    field.removeAttribute('readonly');
    field.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    field.setAttribute('readonly', '');
    return ok;
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest('button[data-copy]');
    if (!button) { return; }
    var field = document.getElementById(button.getAttribute('data-copy'));
    var status = button.nextElementSibling;
    if (!field) { return; }
    function report(ok) {
      if (status) { status.textContent = button.getAttribute(ok ? 'data-done' : 'data-fail'); }
      if (!ok) { field.focus(); field.select(); }
    }
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(field.value).then(function () { report(true); }, function () { report(fallbackCopy(field)); });
    } else {
      report(fallbackCopy(field));
    }
  });

  // Hebrew file name next to our own "בחירת קובץ" button.
  Array.prototype.forEach.call(document.querySelectorAll('.file-input'), function (input) {
    var name = input.parentNode.querySelector('.file-name');
    input.addEventListener('change', function () {
      name.textContent = input.files && input.files.length ? input.files[0].name : name.getAttribute('data-empty');
    });
  });

  Array.prototype.forEach.call(document.querySelectorAll('form[data-autosubmit]'), function (form) {
    Array.prototype.forEach.call(form.querySelectorAll('.js-hide'), function (el) { el.hidden = true; });
    form.addEventListener('change', function () { form.submit(); });
  });
})();
