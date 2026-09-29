(function () {
  function number(value, fallback) {
    var parsed = parseFloat(value);
    return Number.isFinite(parsed) ? parsed : fallback;
  }

  function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
  }

  function playVideo(item) {
    if (!item) return;
    var video = item.querySelector("video.df-pyf__video");
    if (video) {
      if (!video.getAttribute("src") && video.dataset.src) {
        video.setAttribute("src", video.dataset.src);
        video.load();
      }
      video.currentTime = 0;
      var promise = video.play();
      if (promise && typeof promise.catch === "function") promise.catch(function () {});
    }
    var iframe = item.querySelector("iframe.df-pyf__video");
    if (iframe && iframe.dataset.src && iframe.getAttribute("src") !== iframe.dataset.src) {
      iframe.setAttribute("src", iframe.dataset.src);
    }
  }

  function stopVideo(item) {
    if (!item) return;
    var video = item.querySelector("video.df-pyf__video");
    if (video) {
      video.pause();
      if (video.readyState > 0) video.currentTime = 0;
    }
    var iframe = item.querySelector("iframe.df-pyf__video");
    if (iframe) iframe.removeAttribute("src");
  }

  function init(root) {
    if (!root || root.dataset.dfPyfReady === "1") return;

    var viewport = root.querySelector(".df-pyf__viewport");
    var track = root.querySelector(".df-pyf__track");
    if (!viewport || !track) return;

    Array.prototype.slice.call(track.children).forEach(function (item) {
      if (item.classList.contains("df-pyf__item") && item.dataset.clone === "true") {
        item.remove();
      }
    });

    var originalItems = Array.prototype.slice.call(track.children).filter(function (item) {
      return item.classList.contains("df-pyf__item");
    });
    if (!originalItems.length) return;

    root.dataset.dfPyfReady = "1";

    var carousel = root.querySelector(".df-pyf__carousel") || root;
    var arrows = Array.prototype.slice.call(root.querySelectorAll(".df-pyf__arrow"));
    var centerMode = carousel.dataset.centerMode === "on";
    var slidesToShow = Math.max(1, parseInt(carousel.dataset.slidesToShow || "5", 10));
    var loop = carousel.dataset.loop !== "off" && originalItems.length > 1;
    var autoplay = carousel.dataset.autoplay === "on";
    var pauseOnHover = carousel.dataset.pauseOnHover !== "off";
    var activePosition = clamp(number(carousel.dataset.activePosition, 73.5), 35, 85) / 100;
    var dragSpeed = clamp(number(carousel.dataset.dragSpeed, 1), 0.25, 2.5);
    var dragThreshold = Math.max(1, parseInt(carousel.dataset.dragThreshold || "6", 10));
    var transitionSpeed = Math.max(100, parseInt(carousel.dataset.transitionSpeed || "420", 10));
    var autoplayInterval = Math.max(1200, parseInt(carousel.dataset.autoplayInterval || "4200", 10));
    var originalCount = originalItems.length;
    var cloneBuffer = loop ? Math.max(originalCount, slidesToShow + 3) : 0;
    var activeReal = Math.max(0, originalItems.findIndex(function (item) { return item.classList.contains("is-active"); }));
    var active = loop ? cloneBuffer + activeReal : activeReal;
    var items = [];
    var offset = 0;
    var lastPointerX = 0;
    var dragDistance = 0;
    var dragAccumulator = 0;
    var dragSteps = 0;
    var dragging = false;
    var moved = false;
    var pointerDownItem = null;
    var timer = null;
    var mediaTimer = null;
    var normalizeTimer = null;
    var playingItem = null;
    var scrubState = null;
    var settleFrame = null;
    var settling = false;

    track.style.setProperty("--df-pyf-transition-ms", transitionSpeed + "ms");

    function realIndex(index) {
      if (!loop) return clamp(index, 0, originalCount - 1);
      return ((index - cloneBuffer) % originalCount + originalCount) % originalCount;
    }

    function cloneItem(source, virtualIndex) {
      var clone = source.cloneNode(true);
      clone.classList.remove("is-active");
      clone.removeAttribute("aria-current");
      clone.dataset.index = String(virtualIndex);
      clone.dataset.realIndex = String(realIndex(virtualIndex));
      clone.dataset.clone = "true";
      return clone;
    }

    function buildLoop() {
      originalItems.forEach(function (item, index) {
        item.dataset.realIndex = String(index);
        item.dataset.clone = "false";
      });

      if (!loop) {
        items = originalItems;
        return;
      }

      var before = [];
      var after = [];
      var i;

      for (i = cloneBuffer; i > 0; i -= 1) {
        before.push(cloneItem(originalItems[(originalCount - (i % originalCount)) % originalCount], cloneBuffer - i));
      }

      for (i = 0; i < cloneBuffer; i += 1) {
        after.push(cloneItem(originalItems[i % originalCount], cloneBuffer + originalCount + i));
      }

      var beforeFragment = document.createDocumentFragment();
      var afterFragment = document.createDocumentFragment();

      before.forEach(function (item) { beforeFragment.appendChild(item); });
      after.forEach(function (item) { afterFragment.appendChild(item); });
      track.insertBefore(beforeFragment, track.firstChild);
      track.appendChild(afterFragment);
      items = Array.prototype.slice.call(track.querySelectorAll(".df-pyf__item"));
    }

    function setupMedia() {
      Array.prototype.forEach.call(root.querySelectorAll("img, video, iframe"), function (media) {
        media.setAttribute("draggable", "false");
        media.addEventListener("dragstart", function (event) { event.preventDefault(); });
      });
    }

    function anchorRatio() {
      if (centerMode) return 0.5;
      if (window.matchMedia && window.matchMedia("(max-width: 980px)").matches) return 0.5;
      return activePosition;
    }

    function updateVisibleSize() {
      var gap = parseFloat(window.getComputedStyle(track).columnGap || window.getComputedStyle(track).gap || "0") || 0;
      var available = Math.max(80, (viewport.clientWidth - (gap * Math.max(0, slidesToShow - 1))) / slidesToShow);
      root.style.setProperty("--df-pyf-js-slide-size", available + "px");
    }

    function lengthToPixels(value, basis) {
      var parsed = number(value, 0);
      if (String(value).trim().slice(-2) === "vw") return window.innerWidth * parsed / 100;
      if (String(value).trim().slice(-1) === "%") return basis * parsed / 100;
      return parsed;
    }

    function activeItemSize() {
      var rootStyles = window.getComputedStyle(root);
      var activeTarget = rootStyles.getPropertyValue("--df-pyf-active-target").trim() || "470px";
      return Math.min(lengthToPixels(activeTarget, viewport.clientWidth), window.innerWidth * 0.82);
    }

    function finalItemCenter(index) {
      var styles = window.getComputedStyle(track);
      var gap = parseFloat(styles.columnGap || styles.gap || "0") || 0;
      var paddingLeft = parseFloat(styles.paddingLeft || "0") || 0;
      var regularSize = regularItemSize();
      return paddingLeft + index * (regularSize + gap) + activeItemSize() / 2;
    }

    function targetOffset(index) {
      return viewport.clientWidth * anchorRatio() - finalItemCenter(index);
    }

    function applyOffset(value) {
      offset = value;
      track.style.transform = "translate3d(" + value + "px, 0, 0)";
    }

    function normalizeVirtualIndex(index) {
      if (!loop) return clamp(index, 0, items.length - 1);
      if (index < 0 || index >= items.length) return cloneBuffer + realIndex(index);
      return index;
    }

    function itemRealIndex(index) {
      var item = items[index];
      if (!item) return realIndex(index);
      var parsed = parseInt(item.dataset.realIndex || "", 10);
      return Number.isFinite(parsed) ? parsed : realIndex(index);
    }

    function centralIndexForReal(real) {
      var central = items.findIndex(function (item) {
        return item.dataset.clone === "false" && parseInt(item.dataset.realIndex || "-1", 10) === real;
      });
      return central >= 0 ? central : clamp(cloneBuffer + real, 0, items.length - 1);
    }

    function jumpToEquivalentIfNeeded() {
      if (!loop) return;
      if (items[active] && items[active].dataset.clone === "false") return;

      var normalized = centralIndexForReal(activeReal);
      if (normalized === active) return;

      active = normalized;
      root.classList.add("is-normalizing");
      track.style.transition = "none";
      setActive(active, true, true);
      void track.offsetWidth;
      window.requestAnimationFrame(function () {
        window.requestAnimationFrame(function () {
          root.classList.remove("is-normalizing");
          track.style.transition = "";
        });
      });
    }

    function regularItemSize() {
      var regular = items.find(function (item, index) {
        return index !== active && !item.classList.contains("is-active");
      });
      return regular ? regular.offsetWidth : 170;
    }

    function dragStepDistance() {
      var gap = parseFloat(window.getComputedStyle(track).columnGap || window.getComputedStyle(track).gap || "0") || 0;
      return Math.max(56, (regularItemSize() + gap) * 0.52);
    }

    function interpolate(from, to, progress) {
      return from + (to - from) * progress;
    }

    function setScrubItem(item, activeRatio, state) {
      if (!item) return;
      var size = interpolate(state.regularSize, state.activeSize, activeRatio);
      var lift = state.lift * activeRatio;
      var circle = item.querySelector(".df-pyf__circle");
      var title = item.querySelector(".df-pyf__item-title");

      item.style.flexBasis = size + "px";
      item.style.width = size + "px";
      item.style.marginBottom = -lift + "px";
      item.style.transform = "translateY(" + -lift + "px)";
      item.style.zIndex = activeRatio > 0.5 ? "3" : "1";

      if (circle) {
        circle.style.width = size + "px";
        circle.style.height = size + "px";
        circle.style.borderStyle = "solid";
        circle.style.borderColor = "#fff";
        circle.style.borderWidth = 14 * activeRatio + "px";
        circle.style.boxShadow = "0 15px 22px rgba(0, 0, 0, " + 0.12 * activeRatio + ")";
      }

      if (title) {
        title.style.fontSize = interpolate(18, 21, activeRatio) + "px";
        title.style.maxWidth = interpolate(132, 170, activeRatio) + "px";
        title.style.color = "color-mix(in srgb, var(--df-pyf-accent) " + activeRatio * 100 + "%, #050505)";
      }
    }

    function clearScrubItem(item) {
      if (!item) return;
      item.classList.remove("is-scrub-outgoing", "is-scrub-incoming", "is-scrub-past-midpoint");
      ["flex-basis", "width", "margin-bottom", "transform", "z-index"].forEach(function (property) {
        item.style.removeProperty(property);
      });

      var circle = item.querySelector(".df-pyf__circle");
      if (circle) {
        ["width", "height", "border-style", "border-color", "border-width", "box-shadow"].forEach(function (property) {
          circle.style.removeProperty(property);
        });
      }

      var title = item.querySelector(".df-pyf__item-title");
      if (title) {
        ["font-size", "max-width", "color"].forEach(function (property) {
          title.style.removeProperty(property);
        });
      }
    }

    function beginScrub(direction) {
      var targetIndex = normalizeVirtualIndex(active + direction);
      if (targetIndex === active || !items[targetIndex]) return null;
      var target = items[targetIndex];

      if (normalizeTimer) {
        window.clearTimeout(normalizeTimer);
        normalizeTimer = null;
      }

      root.classList.add("is-scrubbing");
      scrubState = {
        fromIndex: active,
        targetIndex: targetIndex,
        direction: direction,
        progress: 0,
        mediaSide: "from",
        regularSize: regularItemSize(),
        activeSize: activeItemSize(),
        lift: 0,
        startTargetCenter: target.offsetLeft + target.offsetWidth / 2 + offset
      };
      items[active].classList.add("is-scrub-outgoing");
      target.classList.add("is-scrub-incoming");
      scrubState.lift = Math.max(0, scrubState.activeSize - scrubState.regularSize - 12);
      return scrubState;
    }

    function updateScrubMedia(progress) {
      if (!scrubState) return;
      var from = items[scrubState.fromIndex];
      var target = items[scrubState.targetIndex];
      var pastMidpoint = progress >= 0.5;
      var mediaSide = pastMidpoint ? "target" : "from";

      from.classList.toggle("is-scrub-past-midpoint", pastMidpoint);
      target.classList.toggle("is-scrub-past-midpoint", pastMidpoint);
      if (scrubState.mediaSide === mediaSide) return;

      scrubState.mediaSide = mediaSide;
      var nextItem = pastMidpoint ? target : from;
      if (playingItem && playingItem !== nextItem) stopVideo(playingItem);
      playingItem = null;

      if (nextItem.querySelector(".df-pyf__video")) {
        playingItem = nextItem;
        playVideo(nextItem);
      }
    }

    function applyScrubProgress(progress) {
      if (!scrubState) return;
      progress = clamp(progress, 0, 1);
      scrubState.progress = progress;

      var from = items[scrubState.fromIndex];
      var target = items[scrubState.targetIndex];
      setScrubItem(from, 1 - progress, scrubState);
      setScrubItem(target, progress, scrubState);
      updateScrubMedia(progress);

      var anchor = viewport.clientWidth * anchorRatio();
      var desiredCenter = interpolate(scrubState.startTargetCenter, anchor, progress);
      applyOffset(desiredCenter - (target.offsetLeft + target.offsetWidth / 2));
    }

    function clearScrubState() {
      if (!scrubState) return;
      clearScrubItem(items[scrubState.fromIndex]);
      clearScrubItem(items[scrubState.targetIndex]);
      scrubState = null;
    }

    function leaveScrubMode() {
      root.classList.remove("is-scrubbing");
      track.style.transition = "";
    }

    function cancelScrub() {
      if (!scrubState) {
        leaveScrubMode();
        return;
      }
      applyScrubProgress(0);
      clearScrubState();
      leaveScrubMode();
      applyOffset(targetOffset(active));
    }

    function commitScrub(keepScrubbing) {
      if (!scrubState) return;
      applyScrubProgress(1);
      var targetIndex = scrubState.targetIndex;
      clearScrubState();
      setActive(targetIndex, false);
      dragSteps += 1;

      if (!keepScrubbing) {
        void track.offsetWidth;
        window.requestAnimationFrame(leaveScrubMode);
      }
    }

    function settleScrub(targetProgress, done) {
      if (!scrubState) {
        if (done) done();
        return;
      }

      settling = true;
      var startProgress = scrubState.progress;
      var startTime = performance.now();
      var duration = Math.min(280, Math.max(160, transitionSpeed * 0.58));

      var update = function (time) {
        var elapsed = clamp((time - startTime) / duration, 0, 1);
        var eased = 1 - Math.pow(1 - elapsed, 3);
        applyScrubProgress(interpolate(startProgress, targetProgress, eased));

        if (elapsed < 1) {
          settleFrame = window.requestAnimationFrame(update);
          return;
        }

        settleFrame = null;
        if (targetProgress === 1) {
          commitScrub(false);
        } else {
          cancelScrub();
          scheduleActiveMedia(items[active], 20);
        }
        settling = false;
        if (done) done();
      };

      settleFrame = window.requestAnimationFrame(update);
    }

    function scheduleActiveMedia(item, delay) {
      if (mediaTimer) window.clearTimeout(mediaTimer);
      mediaTimer = window.setTimeout(function () {
        mediaTimer = null;
        if (items[active] !== item) return;

        var activate = function () {
          if (items[active] !== item) return;
          if (scrubState || playingItem === item) return;
          if (playingItem && playingItem !== item) stopVideo(playingItem);
          playingItem = item;
          playVideo(item);
        };

        if ("requestIdleCallback" in window) {
          window.requestIdleCallback(activate, { timeout: 240 });
        } else {
          window.requestAnimationFrame(activate);
        }
      }, delay);
    }

    function setActive(index, immediate, skipNormalize) {
      active = normalizeVirtualIndex(index);
      activeReal = itemRealIndex(active);
      carousel.dataset.active = String(activeReal);

      items.forEach(function (item, itemIndex) {
        var selected = itemIndex === active;
        item.classList.toggle("is-active", selected);
        item.setAttribute("aria-current", selected ? "true" : "false");
        item.setAttribute("aria-hidden", selected || item.dataset.clone !== "true" ? "false" : "true");
      });

      if (playingItem && playingItem !== items[active]) {
        stopVideo(playingItem);
        playingItem = null;
      }

      if (immediate) {
        track.style.transition = "none";
        applyOffset(targetOffset(active));
        window.requestAnimationFrame(function () { track.style.transition = ""; });
      } else {
        applyOffset(targetOffset(active));
      }

      scheduleActiveMedia(items[active], immediate ? 20 : transitionSpeed + 40);

      if (normalizeTimer) window.clearTimeout(normalizeTimer);
      if (!skipNormalize && loop) {
        normalizeTimer = window.setTimeout(function () {
          normalizeTimer = null;
          jumpToEquivalentIfNeeded();
        }, transitionSpeed + 20);
      }
    }

    function stopAutoplay() {
      if (timer) {
        window.clearInterval(timer);
        timer = null;
      }
    }

    function startAutoplay() {
      stopAutoplay();
      if (!autoplay || originalCount < 2) return;
      timer = window.setInterval(function () { setActive(active + 1, false); }, autoplayInterval);
    }

    function onPointerDown(event) {
      if (settling || (event.button !== undefined && event.button !== 0)) return;
      dragging = true;
      moved = false;
      lastPointerX = event.clientX;
      dragDistance = 0;
      dragAccumulator = 0;
      dragSteps = 0;
      pointerDownItem = event.target && event.target.closest ? event.target.closest(".df-pyf__item") : null;
      viewport.classList.add("is-dragging");
      stopAutoplay();
      if (mediaTimer) {
        window.clearTimeout(mediaTimer);
        mediaTimer = null;
      }
      if (viewport.setPointerCapture && event.pointerId !== undefined) viewport.setPointerCapture(event.pointerId);
    }

    function onPointerMove(event) {
      if (!dragging) return;
      var delta = (event.clientX - lastPointerX) * dragSpeed;
      var stepDistance = dragStepDistance();
      lastPointerX = event.clientX;
      dragDistance += delta;
      dragAccumulator += delta;

      if (Math.abs(dragDistance) > dragThreshold) {
        moved = true;
        event.preventDefault();
      }

      while (Math.abs(dragAccumulator) >= stepDistance) {
        var direction = dragAccumulator < 0 ? 1 : -1;
        if (!scrubState || scrubState.direction !== direction) {
          if (scrubState) cancelScrub();
          beginScrub(direction);
        }
        applyScrubProgress(1);
        commitScrub(true);
        dragAccumulator += direction * stepDistance;
        stepDistance = dragStepDistance();
      }

      if (Math.abs(dragAccumulator) > 0.01) {
        var partialDirection = dragAccumulator < 0 ? 1 : -1;
        if (!scrubState || scrubState.direction !== partialDirection) {
          if (scrubState) cancelScrub();
          beginScrub(partialDirection);
        }
        applyScrubProgress(Math.abs(dragAccumulator) / stepDistance);
      } else if (scrubState) {
        cancelScrub();
      }
    }

    function onPointerUp() {
      if (!dragging) return;
      dragging = false;
      viewport.classList.remove("is-dragging");
      if (!moved && pointerDownItem && track.contains(pointerDownItem)) {
        cancelScrub();
        var clickedIndex = items.indexOf(pointerDownItem);
        if (clickedIndex >= 0) {
          setActive(clickedIndex, false);
        }
        startAutoplay();
      } else if (scrubState) {
        settleScrub(scrubState.progress >= 0.24 ? 1 : 0, startAutoplay);
      } else {
        leaveScrubMode();
        scheduleActiveMedia(items[active], transitionSpeed + 40);
        startAutoplay();
      }
      pointerDownItem = null;
    }

    buildLoop();
    setupMedia();

    viewport.addEventListener("pointerdown", onPointerDown);
    viewport.addEventListener("pointermove", onPointerMove);
    viewport.addEventListener("pointerup", onPointerUp);
    viewport.addEventListener("pointercancel", onPointerUp);
    viewport.addEventListener("lostpointercapture", onPointerUp);
    viewport.addEventListener("click", function (event) {
      var item = event.target && event.target.closest ? event.target.closest(".df-pyf__item") : null;
      if (!item || !track.contains(item)) return;

      if (moved) {
        event.preventDefault();
        event.stopPropagation();
        moved = false;
        return;
      }

      var index = items.indexOf(item);
      if (index < 0 || index === active) return;

      event.preventDefault();
      event.stopPropagation();
      setActive(index, false);
      startAutoplay();
    }, true);

    items.forEach(function (item, index) {
      var button = item.querySelector(".df-pyf__item-button");
      if (!button) return;
      button.addEventListener("click", function (event) {
        if (event.defaultPrevented) return;
        if (moved) {
          event.preventDefault();
          event.stopPropagation();
          moved = false;
          return;
        }
        setActive(index, false);
        startAutoplay();
      });
    });

    arrows.forEach(function (arrow) {
      arrow.addEventListener("click", function () {
        var direction = parseInt(arrow.dataset.direction || "1", 10);
        setActive(active + direction, false);
        startAutoplay();
      });
    });

    if (pauseOnHover) {
      root.addEventListener("mouseenter", stopAutoplay);
      root.addEventListener("mouseleave", startAutoplay);
      root.addEventListener("focusin", stopAutoplay);
      root.addEventListener("focusout", startAutoplay);
    }

    window.addEventListener("resize", function () {
      updateVisibleSize();
      setActive(loop ? cloneBuffer + activeReal : activeReal, true, true);
    });

    updateVisibleSize();
    setActive(active, true, true);
    startAutoplay();
  }

  function boot() {
    Array.prototype.forEach.call(document.querySelectorAll(".df-pyf"), init);
  }

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot); else boot();
  document.addEventListener("et_builder_api_ready", boot);
  window.setTimeout(boot, 500);
})();
