(function ShortixZoomLock() {
  "use strict";

  if (window.ShortixZoomLock) return;

  let lastTouchEnd = 0;
  let initialized = false;

  const DOUBLE_TAP_DELAY = 300;

  function preventMultiTouch(event) {
    if (event.touches && event.touches.length > 1) {
      event.preventDefault();
    }
  }

  function preventDoubleTap(event) {
    const now = Date.now();

    if (now - lastTouchEnd <= DOUBLE_TAP_DELAY) {
      event.preventDefault();
    }

    lastTouchEnd = now;
  }

  function preventSafariGestures(event) {
    event.preventDefault();
  }

  function start() {
    if (initialized) return;

    initialized = true;

    // Block multi-touch pinch gestures
    document.addEventListener(
      "touchmove",
      preventMultiTouch,
      { passive: false, capture: true }
    );

    // Block double-tap zoom
    document.addEventListener(
      "touchend",
      preventDoubleTap,
      { passive: false, capture: true }
    );

    // Block Safari gesture events
    [
      "gesturestart",
      "gesturechange",
      "gestureend"
    ].forEach(type => {
      document.addEventListener(
        type,
        preventSafariGestures,
        { passive: false, capture: true }
      );
    });

    console.info("[Shortix] Zoom lock enabled.");
  }

  function stop() {
    if (!initialized) return;

    document.removeEventListener(
      "touchmove",
      preventMultiTouch,
      true
    );

    document.removeEventListener(
      "touchend",
      preventDoubleTap,
      true
    );

    [
      "gesturestart",
      "gesturechange",
      "gestureend"
    ].forEach(type => {
      document.removeEventListener(
        type,
        preventSafariGestures,
        true
      );
    });

    initialized = false;
    console.info("[Shortix] Zoom lock disabled.");
  }

  window.ShortixZoomLock = {
    start,
    stop,
    get enabled() {
      return initialized;
    }
  };

  start();

})();