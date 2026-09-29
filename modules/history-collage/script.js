(function () {
  "use strict";

  var mobileQuery = window.matchMedia("(max-width: 980px)");
  var reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  function init(root) {
    if (!root || root.dataset.dfHcReady === "1") return;
    root.dataset.dfHcReady = "1";

    var track = root.querySelector(".df-hc__track");
    var items = Array.prototype.slice.call(root.querySelectorAll(".df-hc__item"));
    var dots = Array.prototype.slice.call(root.querySelectorAll(".df-hc__dot"));
    var active = 0;
    var scrollFrame = 0;
    var autoplayTimer = 0;
    var dragging = false;
    var dragStartX = 0;
    var dragStartScroll = 0;

    if (!track || !items.length) return;

    function itemTarget(index) {
      var item = items[index];
      return item.offsetLeft - ((track.clientWidth - item.offsetWidth) / 2);
    }

    function setActive(index) {
      active = Math.max(0, Math.min(items.length - 1, index));
      dots.forEach(function (dot, dotIndex) {
        var isActive = dotIndex === active;
        dot.classList.toggle("is-active", isActive);
        dot.setAttribute("aria-current", isActive ? "true" : "false");
      });
    }

    function nearestIndex() {
      var center = track.scrollLeft + (track.clientWidth / 2);
      var best = 0;
      var distance = Infinity;
      items.forEach(function (item, index) {
        var itemCenter = item.offsetLeft + (item.offsetWidth / 2);
        var nextDistance = Math.abs(center - itemCenter);
        if (nextDistance < distance) {
          distance = nextDistance;
          best = index;
        }
      });
      return best;
    }

    function goTo(index, smooth) {
      if (!mobileQuery.matches) return;
      var next = (index + items.length) % items.length;
      setActive(next);
      track.scrollTo({
        left: itemTarget(next),
        behavior: smooth && !reduceMotion ? "smooth" : "auto",
      });
    }

    function stopAutoplay() {
      if (autoplayTimer) window.clearInterval(autoplayTimer);
      autoplayTimer = 0;
    }

    function startAutoplay() {
      stopAutoplay();
      if (root.dataset.mobileAutoplay !== "on" || !mobileQuery.matches || items.length < 2) return;
      var interval = Math.max(1500, parseInt(root.dataset.autoplayInterval || "4500", 10));
      autoplayTimer = window.setInterval(function () {
        goTo(active + 1, true);
      }, interval);
    }

    dots.forEach(function (dot) {
      dot.addEventListener("click", function () {
        goTo(parseInt(dot.dataset.index || "0", 10), true);
        startAutoplay();
      });
    });

    track.addEventListener("scroll", function () {
      if (!mobileQuery.matches || scrollFrame) return;
      scrollFrame = window.requestAnimationFrame(function () {
        scrollFrame = 0;
        setActive(nearestIndex());
      });
    }, { passive: true });

    track.addEventListener("pointerdown", function (event) {
      if (!mobileQuery.matches || event.pointerType === "touch") return;
      dragging = true;
      dragStartX = event.clientX;
      dragStartScroll = track.scrollLeft;
      track.classList.add("is-dragging");
      track.setPointerCapture(event.pointerId);
      stopAutoplay();
    });

    track.addEventListener("pointermove", function (event) {
      if (!dragging) return;
      track.scrollLeft = dragStartScroll - (event.clientX - dragStartX);
    });

    function finishDrag(event) {
      if (!dragging) return;
      dragging = false;
      track.classList.remove("is-dragging");
      if (event && track.hasPointerCapture(event.pointerId)) track.releasePointerCapture(event.pointerId);
      goTo(nearestIndex(), true);
      startAutoplay();
    }

    track.addEventListener("pointerup", finishDrag);
    track.addEventListener("pointercancel", finishDrag);
    track.addEventListener("mouseenter", stopAutoplay);
    track.addEventListener("mouseleave", startAutoplay);
    track.addEventListener("focusin", stopAutoplay);
    track.addEventListener("focusout", startAutoplay);

    track.addEventListener("keydown", function (event) {
      if (!mobileQuery.matches || (event.key !== "ArrowLeft" && event.key !== "ArrowRight")) return;
      event.preventDefault();
      goTo(active + (event.key === "ArrowRight" ? 1 : -1), true);
      startAutoplay();
    });

    function syncMode() {
      stopAutoplay();
      if (mobileQuery.matches) {
        window.requestAnimationFrame(function () { goTo(active, false); });
        startAutoplay();
      } else {
        track.scrollLeft = 0;
        setActive(0);
      }
    }

    if (typeof mobileQuery.addEventListener === "function") mobileQuery.addEventListener("change", syncMode);
    else if (typeof mobileQuery.addListener === "function") mobileQuery.addListener(syncMode);

    syncMode();
  }

  function boot(scope) {
    var context = scope && scope.querySelectorAll ? scope : document;
    if (context.matches && context.matches(".df-hc")) init(context);
    Array.prototype.forEach.call(context.querySelectorAll(".df-hc"), init);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () { boot(document); });
  } else {
    boot(document);
  }

  document.addEventListener("et_builder_api_ready", function () { boot(document); });

  if ("MutationObserver" in window) {
    new MutationObserver(function (mutations) {
      mutations.forEach(function (mutation) {
        Array.prototype.forEach.call(mutation.addedNodes || [], function (node) {
          if (node && node.nodeType === 1) boot(node);
        });
      });
    }).observe(document.documentElement, { childList: true, subtree: true });
  }
})();
