(function () {
  "use strict";

  var modules = [];
  var ticking = false;
  var reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
  }

  function lerp(from, to, progress) {
    return from + ((to - from) * progress);
  }

  function isBuilder() {
    return document.body.classList.contains("et-fb") || /[?&]et_fb=1/.test(window.location.search);
  }

  function clearLiveGeometry(item) {
    ["--df-bgi-live-left", "--df-bgi-live-top", "--df-bgi-live-width", "--df-bgi-live-height", "--df-bgi-live-radius", "--df-bgi-live-z"].forEach(function (name) {
      item.style.removeProperty(name);
    });
  }

  function chooseTarget(root) {
    var marked = root.querySelectorAll('.df-bgi-item[data-expand="on"]');
    if (marked.length) return marked[marked.length - 1];

    var items = root.querySelectorAll(".df-bgi-item");
    return items.length ? items[items.length - 1] : null;
  }

  function lengthToPixels(value, reference, root) {
    var number = parseFloat(value);
    if (!isFinite(number)) return 0;
    if (/%$/.test(value)) return reference * number / 100;
    if (/vh$/.test(value)) return (window.innerHeight || reference) * number / 100;
    if (/vw$/.test(value)) return (window.innerWidth || reference) * number / 100;
    if (/em$/.test(value)) return number * (parseFloat(window.getComputedStyle(root).fontSize) || 16);
    return number;
  }

  function measureContent(module) {
    var root = module.root;
    var text = root.querySelector('.df-bgi__children [class*="df_badia_animated_text"]');
    var button = root.querySelector(".df-bgi__button");
    if (!text && !button) return;

    var rootHeight = root.getBoundingClientRect().height;
    var styles = window.getComputedStyle(root);
    var isMobile = window.matchMedia && window.matchMedia("(max-width: 767px)").matches;
    var center = isMobile
      ? rootHeight * .49
      : lengthToPixels(styles.getPropertyValue("--df-bgi-content-y").trim() || "50%", rootHeight, root);
    var gap = text && button
      ? lengthToPixels(styles.getPropertyValue("--df-bgi-content-gap").trim() || "28px", rootHeight, root)
      : 0;
    var clearance = lengthToPixels(styles.getPropertyValue("--df-bgi-content-clearance").trim() || "28px", rootHeight, root);
    var textHeight = text ? text.getBoundingClientRect().height : 0;
    var buttonHeight = button ? button.getBoundingClientRect().height : 0;
    var groupHeight = textHeight + gap + buttonHeight;
    var groupTop = center - (groupHeight / 2);
    var rootRect = root.getBoundingClientRect();
    var upperImage = root.querySelector(".df-bgi-item--top-center");
    var lowerImage = root.querySelector(".df-bgi-item--bottom-center");
    var minimumTop = 0;
    var maximumTop = Math.max(0, rootHeight - groupHeight);

    if (upperImage) {
      minimumTop = Math.max(minimumTop, upperImage.getBoundingClientRect().bottom - rootRect.top + clearance);
    }
    if (lowerImage) {
      maximumTop = Math.min(
        maximumTop,
        lowerImage.getBoundingClientRect().top - rootRect.top - clearance - groupHeight
      );
    }

    if (maximumTop >= minimumTop) {
      groupTop = clamp(groupTop, minimumTop, maximumTop);
    } else {
      // When the configured content cannot fit, protect the upper image first.
      groupTop = minimumTop;
    }

    if (text) {
      root.style.setProperty("--df-bgi-live-text-y", (groupTop + (textHeight / 2)) + "px");
    }
    if (button) {
      root.style.setProperty("--df-bgi-live-button-y", (groupTop + textHeight + gap + (buttonHeight / 2)) + "px");
    }
  }

  function measure(module) {
    var root = module.root;
    var wrapper = module.wrapper;
    var target = chooseTarget(root);
    var viewportWidth = document.documentElement.clientWidth || window.innerWidth || 1;
    var viewportHeight = window.innerHeight || document.documentElement.clientHeight || 1;
    var isMobile = window.matchMedia && window.matchMedia("(max-width: 767px)").matches;

    module.disabled = module.baseDisabled || isMobile;

    if (module.target && module.target !== target) {
      module.target.classList.remove("is-expand-target");
      clearLiveGeometry(module.target);
    }

    module.target = target;
    module.viewportHeight = viewportHeight;
    module.scrollDistance = viewportHeight * module.scrollLength;

    if (!target || module.disabled) {
      if (target) {
        target.classList.remove("is-expand-target");
        clearLiveGeometry(target);
      }
      measureContent(module);
      root.style.setProperty("--df-bgi-children-z", "2");
      root.style.setProperty("--df-bgi-progress", "0");
      wrapper.style.setProperty("--df-bgi-module-height", root.getBoundingClientRect().height + "px");
      return;
    }

    target.classList.add("is-expand-target");
    clearLiveGeometry(target);
    measureContent(module);

    var rootRect = root.getBoundingClientRect();
    var targetRect = target.getBoundingClientRect();
    var targetStyle = window.getComputedStyle(target);

    module.start = {
      left: targetRect.left - rootRect.left,
      top: targetRect.top - rootRect.top,
      width: targetRect.width,
      height: targetRect.height,
      radius: parseFloat(targetStyle.borderTopLeftRadius) || 0,
    };
    module.end = {
      // Divi's native module sizing belongs to the initial composition only.
      // Offset from the sized module to the viewport so the expanded image is
      // always edge-to-edge, even when the module has a max width/alignment.
      left: -rootRect.left,
      top: 0,
      width: viewportWidth,
      height: viewportHeight,
      radius: 0,
    };

    wrapper.style.setProperty("--df-bgi-module-height", (rootRect.height + module.scrollDistance) + "px");
    render(module, module.current);
  }

  function render(module, progress) {
    if (!module.target || !module.start || !module.end) return;

    var start = module.start;
    var end = module.end;
    var target = module.target;

    target.style.setProperty("--df-bgi-live-left", lerp(start.left, end.left, progress) + "px");
    target.style.setProperty("--df-bgi-live-top", lerp(start.top, end.top, progress) + "px");
    target.style.setProperty("--df-bgi-live-width", lerp(start.width, end.width, progress) + "px");
    target.style.setProperty("--df-bgi-live-height", lerp(start.height, end.height, progress) + "px");
    target.style.setProperty("--df-bgi-live-radius", lerp(start.radius, end.radius, progress) + "px");
    target.style.setProperty("--df-bgi-live-z", progress > .001 ? "40" : "var(--df-bgi-z, 2)");
    module.root.style.setProperty("--df-bgi-children-z", progress > .001 ? "20" : "2");
    module.root.style.setProperty("--df-bgi-progress", progress.toFixed(4));
  }

  function targetProgress(module) {
    if (module.disabled || !module.target) return 0;
    var rect = module.wrapper.getBoundingClientRect();
    return clamp((-rect.top) / Math.max(1, module.scrollDistance), 0, 1);
  }

  function frame() {
    ticking = false;
    var keepGoing = false;

    modules.forEach(function (module) {
      module.goal = targetProgress(module);
      var delta = module.goal - module.current;

      if (Math.abs(delta) < .0008) {
        module.current = module.goal;
      } else {
        module.current += delta * module.smoothing;
        keepGoing = true;
      }

      render(module, module.current);
    });

    if (keepGoing) requestTick();
  }

  function requestTick() {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(frame);
  }

  function init(root) {
    if (!root || root.dataset.dfBgiReady === "true") return;

    var wrapper = root.closest(".et_pb_df_badia_grid_image") || root.closest(".et_pb_module") || root.parentElement;
    if (!wrapper) return;

    var baseDisabled = reduceMotion || isBuilder() || root.dataset.scrollAnimation !== "on";
    var module = {
      root: root,
      wrapper: wrapper,
      target: null,
      start: null,
      end: null,
      current: 0,
      goal: 0,
      scrollLength: clamp(parseFloat(root.dataset.scrollLength) || 1.6, .5, 4),
      smoothing: clamp(parseFloat(root.dataset.scrollSmoothing) || .14, .04, .35),
      baseDisabled: baseDisabled,
      disabled: baseDisabled,
    };

    root.dataset.dfBgiReady = "true";
    modules.push(module);
    measure(module);

    Array.prototype.forEach.call(root.querySelectorAll("img"), function (image) {
      if (!image.complete) image.addEventListener("load", function () { measure(module); requestTick(); }, { once: true });
    });

    if (window.ResizeObserver) {
      module.resizeObserver = new ResizeObserver(function () {
        measure(module);
        requestTick();
      });
      module.resizeObserver.observe(root);
      [
        root.querySelector('.df-bgi__children [class*="df_badia_animated_text"]'),
        root.querySelector(".df-bgi__button"),
      ].forEach(function (element) {
        if (element) module.resizeObserver.observe(element);
      });
    }
  }

  function scan(scope) {
    var root = scope || document;
    if (root.matches && root.matches(".df-bgi")) init(root);
    Array.prototype.forEach.call(root.querySelectorAll ? root.querySelectorAll(".df-bgi") : [], init);
    requestTick();
  }

  function boot() {
    scan(document);

    if (window.MutationObserver) {
      var observer = new MutationObserver(function (records) {
        records.forEach(function (record) {
          Array.prototype.forEach.call(record.addedNodes || [], function (node) {
            if (node && node.nodeType === 1) scan(node);
          });
        });
      });
      observer.observe(document.body, { childList: true, subtree: true });
    }
  }

  window.addEventListener("scroll", requestTick, { passive: true });
  window.addEventListener("resize", function () {
    modules.forEach(measure);
    requestTick();
  }, { passive: true });

  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(function () {
      modules.forEach(measure);
      requestTick();
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot, { once: true });
  } else {
    boot();
  }
})();
