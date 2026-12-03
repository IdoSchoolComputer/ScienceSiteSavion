// Topic page: loads a game when the student presses its start button, shows it at its full height and offers a
// fullscreen button. Real fullscreen where the browser allows it; otherwise the game fills the window (phones, iPads).
(function () {
  'use strict';
  function frames() { return Array.prototype.slice.call(document.querySelectorAll('iframe.game')); }
  var overlayFrame = null;
  var closeButton = null;

  function tell(frame, on) {
    if (frame.contentWindow) { frame.contentWindow.postMessage({ savionFs: on }, location.origin); }
  }

  window.addEventListener('message', function (event) {
    if (event.origin !== location.origin || !event.data || typeof event.data.savionHeight !== 'number') { return; }
    frames().forEach(function (frame) {
      if (frame.contentWindow === event.source) {
        frame.style.height = Math.min(Math.max(Math.round(event.data.savionHeight), 320), 12000) + 'px';
      }
    });
  });

  function openOverlay(frame) {
    overlayFrame = frame;
    frame.classList.add('fill-window');
    document.body.classList.add('no-scroll');
    closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'fill-close';
    closeButton.textContent = '✕ סגירה';
    closeButton.addEventListener('click', closeOverlay);
    document.body.appendChild(closeButton);
    tell(frame, true);
  }

  function closeOverlay() {
    if (!overlayFrame) { return; }
    overlayFrame.classList.remove('fill-window');
    document.body.classList.remove('no-scroll');
    if (closeButton) { closeButton.remove(); closeButton = null; }
    tell(overlayFrame, false);
    overlayFrame = null;
  }

  document.addEventListener('keydown', function (event) { if (event.key === 'Escape') { closeOverlay(); } });

  // Swap the start card for the game itself. Focus moves into the game so keyboard users can play at once.
  Array.prototype.forEach.call(document.querySelectorAll('[data-start]'), function (link) {
    link.addEventListener('click', function (event) {
      event.preventDefault();
      var id = link.getAttribute('data-start');
      var frame = document.createElement('iframe');
      frame.className = 'game';
      frame.id = 'frame-' + id;
      frame.src = '/game/' + id;
      frame.title = link.getAttribute('data-title') || '';
      frame.setAttribute('allow', 'fullscreen');
      frame.setAttribute('allowfullscreen', '');
      link.closest('.game-start').replaceWith(frame);
      frame.focus();
      var button = document.querySelector('[data-fullscreen="frame-' + id + '"]');
      if (button) { button.hidden = false; }
    });
  });

  Array.prototype.forEach.call(document.querySelectorAll('[data-fullscreen]'), function (button) {
    button.addEventListener('click', function () {
      var frame = document.getElementById(button.getAttribute('data-fullscreen'));
      if (!frame) { return; }
      if (overlayFrame) { closeOverlay(); return; }
      if (document.fullscreenElement) { document.exitFullscreen(); return; }
      if (!frame.requestFullscreen) { openOverlay(frame); return; }
      frame.requestFullscreen().catch(function () { openOverlay(frame); });
    });
  });

  // Tell the game page when it is the fullscreen element, so it can fill the screen.
  document.addEventListener('fullscreenchange', function () {
    frames().forEach(function (frame) { tell(frame, document.fullscreenElement === frame); });
  });

  // Keyboard users need to see which game or deck has focus. Browsers apply no :focus style to an iframe while
  // focus is inside it, so mark its box when the page hands focus to a frame, and clear it when focus returns.
  function clearFrameFocus() {
    Array.prototype.forEach.call(document.querySelectorAll('.frame-focus'), function (el) { el.classList.remove('frame-focus'); });
  }
  window.addEventListener('blur', function () {
    setTimeout(function () {
      clearFrameFocus();
      var active = document.activeElement;
      var box = active && active.tagName === 'IFRAME' && active.closest('.game-frame, .deck-card');
      if (box) { box.classList.add('frame-focus'); }
    }, 0);
  });
  window.addEventListener('focus', clearFrameFocus);
  document.addEventListener('focusin', clearFrameFocus);
})();
