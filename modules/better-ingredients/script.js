(function () {
  "use strict";

  var modules = [];
  var ticking = false;
  var reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
  }

  function mobileMode() {
    return window.matchMedia && window.matchMedia("(max-width: 980px)").matches;
  }

  function documentTop(element) {
    var rect = element.getBoundingClientRect();
    return rect.top + (window.pageYOffset || document.documentElement.scrollTop || 0);
  }

  function previousAnimatedHeading(el) {
    if (el.dataset.pinPreviousHeading !== "on" || !window.matchMedia("(min-width: 981px)").matches) return null;
    var section = el.closest(".et_pb_section");
    if (!section) return null;

    var moduleTop = documentTop(el);
    var candidates = Array.prototype.slice.call(section.querySelectorAll(".df-bat")).filter(function (item) {
      return !item.closest(".df-bi__embedded-heading") && documentTop(item) <= moduleTop;
    });
    if (!candidates.length) return null;

    var root = candidates[candidates.length - 1];
    var wrapper = root.closest(".et_pb_module") || root;
    var row = wrapper.closest(".et_pb_row") || wrapper;

    return {
      root: root,
      wrapper: wrapper,
      row: row,
    };
  }

  function embedAnimatedHeading(sticky, heading) {
    if (!heading || !heading.wrapper || !heading.row) return null;

    var clone = heading.wrapper.cloneNode(true);
    clone.classList.add("df-bi__embedded-heading");
    clone.removeAttribute("id");
    Array.prototype.forEach.call(clone.querySelectorAll("[id]"), function (item) {
      item.removeAttribute("id");
    });

    var cloneRoot = clone.matches(".df-bat") ? clone : clone.querySelector(".df-bat");
    if (cloneRoot) {
      cloneRoot.removeAttribute("data-df-bat-ready");
      cloneRoot.classList.remove("is-visible");
    }

    heading.row.classList.remove("df-bi-linked-heading");
    heading.row.classList.add("df-bi-heading-origin");
    sticky.insertBefore(clone, sticky.firstChild);

    return clone;
  }

  function fitEmbeddedHeading(module) {
    if (!module.heading) return;

    var firstTextLine = module.heading.querySelector(".df-bat__text-one > *");
    if (!firstTextLine) return;

    module.heading.classList.remove("df-bi__embedded-heading--single-line");
    firstTextLine.style.whiteSpace = "nowrap";
    var availableWidth = module.sticky.clientWidth;
    var requiredWidth = firstTextLine.scrollWidth;
    firstTextLine.style.removeProperty("white-space");

    if (availableWidth > 0 && requiredWidth <= (availableWidth * 1.05)) {
      module.heading.classList.add("df-bi__embedded-heading--single-line");
    }
  }

  function measureModule(module) {
    module.mobile = mobileMode();
    module.el.classList.toggle("is-mobile-slider", module.mobile);

    if (module.mobile) {
      module.el.style.removeProperty("min-height");
      module.el.style.removeProperty("--df-bi-sticky-height");
      return;
    }

    module.viewHeight = window.innerHeight || document.documentElement.clientHeight || 1;
    module.scrollDistance = Math.max(1, module.viewHeight * module.scrollLength);
    module.startY = documentTop(module.el);

    fitEmbeddedHeading(module);

    var stickyHeight = module.sticky.getBoundingClientRect().height;
    var stickyTopPixels = parseFloat(window.getComputedStyle(module.sticky).top) || 0;
    var rootTop = documentTop(module.el);
    var startOffsetPixels = (module.viewHeight * module.startViewport) + module.startOffset;
    var desiredRootHeight = module.startY - startOffsetPixels + module.scrollDistance + stickyTopPixels + stickyHeight - rootTop;

    module.el.style.setProperty("--df-bi-sticky-height", stickyHeight + "px");
    module.el.style.minHeight = Math.max(stickyHeight, desiredRootHeight) + "px";
  }

  function setActive(module, nextIndex) {
    var total = module.steps.length;
    var index = clamp(nextIndex, 0, total - 1);

    if (module.active === index) return;
    module.active = index;
    module.el.setAttribute("data-active", String(index));
    if (module.nav) {
      module.nav.setAttribute("data-active", String(index));
    }

    module.navItems.forEach(function (item, itemIndex) {
      item.classList.toggle("is-active", itemIndex === index);
      item.classList.toggle("is-past", itemIndex < index);
      var button = item.querySelector("button");
      if (button) button.setAttribute("aria-current", itemIndex === index ? "step" : "false");
    });

    module.media.forEach(function (item, itemIndex) {
      item.classList.toggle("is-active", itemIndex === index);
      item.classList.toggle("is-before", itemIndex < index);
      item.classList.toggle("is-after", itemIndex > index);
    });

    module.steps.forEach(function (item, itemIndex) {
      item.classList.toggle("is-active", itemIndex === index);
      item.classList.toggle("is-before", itemIndex < index);
      item.classList.toggle("is-after", itemIndex > index);
    });
  }

  function progressFor(module) {
    var startOffset = (module.viewHeight * module.startViewport) + module.startOffset;
    var pageY = window.pageYOffset || document.documentElement.scrollTop || 0;
    var rawProgress = (pageY + startOffset - module.startY) / module.scrollDistance;
    var progress = rawProgress / module.endProgress;

    return clamp(progress, 0, 1);
  }

  function update() {
    ticking = false;

    modules.forEach(function (module) {
      if (module.disabled || module.mobile) return;

      var rect = module.el.getBoundingClientRect();
      var viewHeight = window.innerHeight || document.documentElement.clientHeight || 1;
      if (rect.bottom < 0 || rect.top > viewHeight) return;

      var progress = progressFor(module);
      var active = progress >= module.qualityAt
        ? 2
        : progress >= module.processAt
          ? 1
          : 0;

      setActive(module, active);
    });
  }

  function requestUpdate() {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(update);
  }

  function scrollToStep(module, index) {
    var step = clamp(index, 0, module.steps.length - 1);
    var targetProgress = step === 0 ? 0 : (step === 1 ? module.processAt : module.qualityAt);
    var rawTargetProgress = targetProgress * module.endProgress;
    var startOffset = (module.viewHeight * module.startViewport) + module.startOffset;
    var target = module.startY + (module.scrollDistance * rawTargetProgress) - startOffset + 2;

    window.scrollTo({
      top: target,
      behavior: reduceMotion ? "auto" : "smooth",
    });
  }

  function setupModule(el) {
    if (el.dataset.dfBiReady === "1") return;
    el.dataset.dfBiReady = "1";

    var sticky = el.querySelector(".df-bi__sticky");
    var nav = el.querySelector(".df-bi__nav");
    var steps = Array.prototype.slice.call(el.querySelectorAll(".df-bi__step"));
    var navItems = Array.prototype.slice.call(el.querySelectorAll(".df-bi__nav-item"));
    var media = Array.prototype.slice.call(el.querySelectorAll(".df-bi__media"));
    var heading = previousAnimatedHeading(el);
    var sequenceStartY = documentTop(heading ? heading.row : el);
    var embeddedHeading = embedAnimatedHeading(sticky, heading);
    var viewHeight = window.innerHeight || document.documentElement.clientHeight || 1;
    var processAt = clamp(parseFloat(el.dataset.processAt || "34") / 100, 0.01, 0.98);
    var qualityAt = clamp(parseFloat(el.dataset.qualityAt || "67") / 100, 0.02, 0.99);
    var releaseOnQuality = el.dataset.releaseOnQuality !== "off";
    var endProgress = clamp(parseFloat(el.dataset.animationEnd || "100") / 100, 0.2, 1);

    if (releaseOnQuality) {
      processAt = clamp(processAt / qualityAt, 0.01, 0.98);
      qualityAt = 1;
      endProgress = 1;
    }

    if (!sticky || steps.length < 2) {
      el.classList.add("is-scroll-disabled");
      return;
    }

    var module = {
      el: el,
      sticky: sticky,
      nav: nav,
      steps: steps,
      navItems: navItems,
      media: media,
      active: -1,
      disabled: reduceMotion,
      mobile: mobileMode(),
      viewHeight: viewHeight,
      scrollLength: clamp(parseFloat(el.dataset.scrollLength || "140") / 100, 0.5, 3),
      scrollDistance: 1,
      startViewport: clamp(parseFloat(el.dataset.scrollStart || "10") / 100, 0, 1),
      startOffset: clamp(parseFloat(el.dataset.scrollStartOffset || "20"), -200, 200),
      processAt: processAt,
      qualityAt: qualityAt,
      endProgress: endProgress,
      releaseOnQuality: releaseOnQuality,
      heading: embeddedHeading,
      headingOrigin: heading ? heading.row : null,
      startY: sequenceStartY,
    };

    module.qualityAt = Math.max(module.processAt + 0.01, module.qualityAt);
    measureModule(module);

    if (module.disabled) {
      el.classList.add("is-scroll-disabled");
    }

    navItems.forEach(function (item, index) {
      var button = item.querySelector("button");
      if (!button) return;
      button.addEventListener("click", function () {
        if (module.mobile) {
          setActive(module, index);
        } else {
          scrollToStep(module, index);
        }
      });
    });

    if (nav) {
      nav.addEventListener("keydown", function (event) {
        if (!module.mobile || (event.key !== "ArrowLeft" && event.key !== "ArrowRight")) return;
        event.preventDefault();
        var next = clamp(module.active + (event.key === "ArrowRight" ? 1 : -1), 0, navItems.length - 1);
        setActive(module, next);
        var nextButton = navItems[next] && navItems[next].querySelector("button");
        if (nextButton) nextButton.focus();
      });
    }

    var swipeSurface = el.querySelector(".df-bi__content");
    if (swipeSurface) {
      var pointerStartX = null;
      var pointerStartY = null;

      swipeSurface.addEventListener("pointerdown", function (event) {
        if (!module.mobile) return;
        pointerStartX = event.clientX;
        pointerStartY = event.clientY;
      });

      swipeSurface.addEventListener("pointerup", function (event) {
        if (!module.mobile || pointerStartX === null || pointerStartY === null) return;
        var deltaX = event.clientX - pointerStartX;
        var deltaY = event.clientY - pointerStartY;
        pointerStartX = null;
        pointerStartY = null;

        if (Math.abs(deltaX) < 42 || Math.abs(deltaX) <= Math.abs(deltaY)) return;
        setActive(module, module.active + (deltaX < 0 ? 1 : -1));
      });

      swipeSurface.addEventListener("pointercancel", function () {
        pointerStartX = null;
        pointerStartY = null;
      });
    }

    var initial = parseInt(el.getAttribute("data-initial-step") || "0", 10);
    setActive(module, isNaN(initial) ? 0 : initial);
    modules.push(module);

    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(function () {
        measureModule(module);
        requestUpdate();
      });
    }
  }

  function init() {
    Array.prototype.slice.call(document.querySelectorAll(".df-bi")).forEach(setupModule);
    requestUpdate();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }

  window.addEventListener("scroll", requestUpdate, { passive: true });
  window.addEventListener("resize", function () {
    modules.forEach(measureModule);
    requestUpdate();
  });
})();
