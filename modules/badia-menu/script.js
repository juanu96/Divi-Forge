(function () {
  "use strict";

  function isBuilder() {
    return document.body.classList.contains("et-fb") || /[?&]et_fb=1/.test(window.location.search);
  }

  function syncBodyLock() {
    document.body.classList.toggle("df-bm-menu-open", Boolean(document.querySelector(".df-bm.is-open")));
  }

  function focusableElements(root) {
    return Array.prototype.slice.call(root.querySelectorAll(
      'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
    )).filter(function (element) {
      return element.offsetParent !== null;
    });
  }

  function init(root) {
    if (!root || root.dataset.dfBmReady === "1") return;

    var toggle = root.querySelector(".df-bm__toggle");
    var overlay = root.querySelector(".df-bm__overlay");
    if (!toggle || !overlay) return;

    root.dataset.dfBmReady = "1";
    var lastFocus = null;

    function setOpen(open, restoreFocus) {
      var isOpen = Boolean(open);
      root.classList.toggle("is-open", isOpen);
      toggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
      overlay.setAttribute("aria-hidden", isOpen ? "false" : "true");
      syncBodyLock();

      if (isOpen) {
        lastFocus = document.activeElement;
        window.requestAnimationFrame(function () {
          var focusable = focusableElements(overlay);
          if (focusable[0]) focusable[0].focus();
        });
      } else if (restoreFocus && lastFocus && typeof lastFocus.focus === "function") {
        lastFocus.focus();
      }
    }

    toggle.addEventListener("click", function () {
      if (isBuilder()) return;
      setOpen(!root.classList.contains("is-open"), false);
    });

    overlay.addEventListener("click", function (event) {
      var link = event.target && event.target.closest ? event.target.closest("a[href]") : null;
      if (link) setOpen(false, false);
    });

    root.addEventListener("keydown", function (event) {
      if (!root.classList.contains("is-open")) return;

      if (event.key === "Escape") {
        event.preventDefault();
        setOpen(false, true);
        return;
      }

      if (event.key !== "Tab") return;
      var focusable = focusableElements(root);
      if (!focusable.length) return;
      var first = focusable[0];
      var last = focusable[focusable.length - 1];

      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    });

    window.addEventListener("resize", function () {
      if (window.matchMedia && window.matchMedia("(min-width: 981px)").matches) {
        setOpen(false, false);
      }
    });
  }

  function boot() {
    Array.prototype.forEach.call(document.querySelectorAll(".df-bm"), init);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }

  document.addEventListener("et_builder_api_ready", boot);
  window.setTimeout(boot, 500);
})();
