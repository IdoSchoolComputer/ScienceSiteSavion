// Topic page: shows each game at its full height and offers a fullscreen button.
// Real fullscreen where the browser allows it; otherwise the game fills the window (phones, iPads).
(function () {
  'use strict';
  var frames = Array.prototype.slice.call(document.querySelectorAll('iframe.game'));
  var overlayFrame = null;
  var closeButton = null;

  function tell(frame, on) {
    if (frame.contentWindow) { frame.contentWindow.postMessage({ savionFs: on }, location.origin); }
  }

  window.addEventListener('message', function (event) {
    if (event.origin !== location.origin || !event.data || typeof event.data.savionHeight !== 'number') { return; }
    frames.forEach(function (frame) {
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

  Array.prototype.forEach.call(document.querySelectorAll('[data-fullscreen]'), function (button) {
    var frame = document.getElementById(button.getAttribute('data-fullscreen'));
    if (!frame) { return; }
    button.hidden = false;
    button.addEventListener('click', function () {
      if (overlayFrame) { closeOverlay(); return; }
      if (document.fullscreenElement) { document.exitFullscreen(); return; }
      if (!frame.requestFullscreen) { openOverlay(frame); return; }
      frame.requestFullscreen().catch(function () { openOverlay(frame); });
    });
  });

  // Tell the game page when it is the fullscreen element, so it can fill the screen.
  document.addEventListener('fullscreenchange', function () {
    frames.forEach(function (frame) { tell(frame, document.fullscreenElement === frame); });
  });
})();
