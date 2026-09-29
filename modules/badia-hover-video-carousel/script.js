(function () {
  "use strict";

  function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
  }

  function init(root) {
    if (!root || root.dataset.dfBhvcReady === "1") return;

    var viewport = root.querySelector(".df-bhvc__viewport");
    var track = root.querySelector(".df-bhvc__track");
    var originalSlides = Array.prototype.slice.call(root.querySelectorAll(".df-bhvc__slide"));
    var slides = originalSlides.slice();
    if (!viewport || !track || !originalSlides.length) return;

    root.dataset.dfBhvcReady = "1";

    var arrows = Array.prototype.slice.call(root.querySelectorAll(".df-bhvc__arrow"));
    var dotsRoot = root.querySelector(".df-bhvc__dots");
    var loop = root.dataset.loop === "on";
    var dragEnabled = root.dataset.drag === "on" && !document.body.classList.contains("et-fb");
    var centerMode = root.dataset.centerMode === "on";
    var autoplay = root.dataset.autoplay === "on" && !document.body.classList.contains("et-fb");
    var autoplayInterval = clamp(parseInt(root.dataset.autoplayInterval || "4000", 10), 1000, 20000);
    var activePosition = clamp(parseInt(root.dataset.activePosition || "3", 10), 1, 8);
    var dragThreshold = clamp(parseFloat(root.dataset.dragThreshold || "20") / 100, .05, .5);
    var resetVideo = root.dataset.resetVideo === "on";
    var scrollBy = Math.max(1, parseInt(root.dataset.scrollBy || "1", 10));
    var originalCount = originalSlides.length;
    var loopBufferSets = Math.max(1, Math.min(scrollBy, originalCount));
    var dots = [];
    var pageCount = 1;
    var activePage = 0;
    var pointer = null;
    var scrollTimer = null;
    var centerOffset = 0;
    var loopBase = 0;
    var pendingLoopReset = null;
    var autoplayTimer = null;

    if (loop && originalCount > 1) {
      var before = document.createDocumentFragment();
      var after = document.createDocumentFragment();

      for (var setIndex = 0; setIndex < loopBufferSets; setIndex += 1) {
        originalSlides.forEach(function (slide) {
          var previousClone = slide.cloneNode(true);
          var nextClone = slide.cloneNode(true);

          [previousClone, nextClone].forEach(function (clone) {
            clone.dataset.clone = "true";
            clone.setAttribute("aria-hidden", "true");
            clone.setAttribute("tabindex", "-1");
            var cloneVideo = clone.querySelector("video");
            if (cloneVideo) cloneVideo.preload = "none";
          });

          before.appendChild(previousClone);
          after.appendChild(nextClone);
        });
      }

      track.insertBefore(before, track.firstChild);
      track.appendChild(after);
      slides = Array.prototype.slice.call(track.querySelectorAll(".df-bhvc__slide"));
    }

    function visibleSlides() {
      var styles = window.getComputedStyle(root);
      return Math.max(1, parseFloat(styles.getPropertyValue("--df-bhvc-visible")) || 1);
    }

    function syncGeometry() {
      var styles = window.getComputedStyle(track);
      var gap = parseFloat(styles.columnGap || styles.gap) || 0;
      var visible = visibleSlides();
      var wholeSlides = Math.floor(visible);
      var fraction = visible - wholeSlides;
      var visibleGaps = centerMode && fraction > .001
        ? wholeSlides + 1
        : Math.max(0, Math.ceil(visible) - 1);
      var slideWidth = Math.max(1, (viewport.clientWidth - (visibleGaps * gap)) / visible);

      root.style.setProperty("--df-bhvc-container-width", viewport.clientWidth + "px");
      root.style.setProperty("--df-bhvc-slide-width", slideWidth + "px");
      centerOffset = centerMode && fraction > .001
        ? (1 - (fraction / 2)) * slideWidth
        : 0;
    }

    function slideStep() {
      if (slides.length < 2) return slides[0].getBoundingClientRect().width || viewport.clientWidth;
      return Math.abs(slides[1].offsetLeft - slides[0].offsetLeft) || slides[0].getBoundingClientRect().width;
    }

    function maxScroll() {
      return Math.max(0, viewport.scrollWidth - viewport.clientWidth);
    }

    function syncLoopBase() {
      loopBase = loop && originalCount > 1
        ? (loopBufferSets * originalCount * slideStep()) + centerOffset
        : centerOffset;
    }

    function targetForPage(page) {
      var start = loop && originalCount > 1 ? loopBase : centerOffset;
      var target = start + (page * slideStep() * scrollBy);
      return loop ? target : Math.min(maxScroll(), Math.max(0, target));
    }

    function rawCurrentPage() {
      var distance = slideStep() * scrollBy;
      if (!distance) return 0;
      var start = loop && originalCount > 1 ? loopBase : centerOffset;
      return Math.round((viewport.scrollLeft - start) / distance);
    }

    function currentPage() {
      var page = rawCurrentPage();
      if (loop && pageCount > 1) return ((page % pageCount) + pageCount) % pageCount;
      return clamp(page, 0, pageCount - 1);
    }

    function paintNavigation() {
      dots.forEach(function (dot, index) {
        var selected = index === activePage;
        dot.classList.toggle("is-active", selected);
        dot.setAttribute("aria-selected", selected ? "true" : "false");
      });

      if (!loop) {
        arrows.forEach(function (arrow) {
          var direction = parseInt(arrow.dataset.direction || "1", 10);
          arrow.disabled = direction < 0 ? activePage === 0 : activePage >= pageCount - 1;
        });
      }
    }

    function updateActiveSlide() {
      var viewportRect = viewport.getBoundingClientRect();
      var fullyVisible = slides.filter(function (slide) {
        var rect = slide.getBoundingClientRect();
        return rect.width > 0 && rect.left >= viewportRect.left - 2 && rect.right <= viewportRect.right + 2;
      });

      if (!fullyVisible.length) {
        fullyVisible = slides.filter(function (slide) {
          var rect = slide.getBoundingClientRect();
          var visibleWidth = Math.min(rect.right, viewportRect.right) - Math.max(rect.left, viewportRect.left);
          return rect.width > 0 && visibleWidth >= rect.width * .5;
        });
      }

      var selectedIndex = clamp(activePosition - 1, 0, Math.max(0, fullyVisible.length - 1));
      var selected = fullyVisible[selectedIndex] || null;
      slides.forEach(function (slide) {
        slide.classList.toggle("is-active", slide === selected);
      });
    }

    function updateNavigation() {
      activePage = currentPage();
      paintNavigation();
      updateActiveSlide();
    }

    function jumpTo(left) {
      var behavior = viewport.style.scrollBehavior;
      viewport.style.scrollBehavior = "auto";
      viewport.scrollLeft = left;
      void viewport.offsetWidth;
      viewport.style.scrollBehavior = behavior;
    }

    function normalizeLoopPosition() {
      if (pendingLoopReset === null) return;
      var resetTarget = pendingLoopReset;
      pendingLoopReset = null;
      jumpTo(resetTarget);
      paintNavigation();
      updateActiveSlide();
    }

    function stopAutoplay() {
      if (!autoplayTimer) return;
      window.clearInterval(autoplayTimer);
      autoplayTimer = null;
    }

    function startAutoplay() {
      stopAutoplay();
      if (!autoplay || pageCount < 2 || document.hidden) return;
      autoplayTimer = window.setInterval(function () {
        var nextPage = !loop && activePage >= pageCount - 1 ? 0 : activePage + 1;
        goToPage(nextPage);
      }, autoplayInterval);
    }

    function restartAutoplay() {
      stopAutoplay();
      startAutoplay();
    }

    function goToPage(page) {
      if (loop && originalCount > 1) {
        var rawPage = page;
        var normalizedPage = ((rawPage % pageCount) + pageCount) % pageCount;
        pendingLoopReset = rawPage === normalizedPage ? null : targetForPage(normalizedPage);
        activePage = normalizedPage;
        viewport.scrollTo({ left: targetForPage(rawPage), behavior: "smooth" });
        paintNavigation();
        return;
      } else {
        page = clamp(page, 0, pageCount - 1);
      }
      viewport.scrollTo({ left: targetForPage(page), behavior: "smooth" });
      activePage = page;
      paintNavigation();
    }

    function buildDots() {
      pageCount = loop && originalCount > 1
        ? originalCount
        : Math.max(1, Math.ceil(Math.max(0, maxScroll() - centerOffset) / Math.max(1, slideStep() * scrollBy)) + 1);
      if (!dotsRoot) return;
      dotsRoot.textContent = "";
      dots = [];

      for (var index = 0; index < pageCount; index += 1) {
        var dot = document.createElement("button");
        dot.type = "button";
        dot.className = "df-bhvc__dot" + (index === activePage ? " is-active" : "");
        dot.setAttribute("role", "tab");
        dot.setAttribute("aria-label", "Go to carousel page " + (index + 1));
        dot.dataset.page = String(index);
        dot.addEventListener("click", function () {
          var requested = parseInt(this.dataset.page || "0", 10);
          if (loop && pageCount > 1) {
            var delta = requested - activePage;
            if (delta > pageCount / 2) delta -= pageCount;
            if (delta < pageCount / -2) delta += pageCount;
            goToPage(activePage + delta);
          } else {
            goToPage(requested);
          }
          restartAutoplay();
        });
        dotsRoot.appendChild(dot);
        dots.push(dot);
      }
      updateNavigation();
    }

    function stopVideo(slide) {
      var video = slide.querySelector("video");
      slide.classList.remove("is-hovered");
      if (video) {
        video.pause();
        if (resetVideo) {
          try { video.currentTime = 0; } catch (error) {}
        }
      }
      if (!track.querySelector(".df-bhvc__slide.is-hovered")) root.classList.remove("has-hovered");
    }

    function playVideo(slide) {
      var video = slide.querySelector("video");
      slides.forEach(function (candidate) {
        if (candidate !== slide) stopVideo(candidate);
      });
      slide.classList.add("is-hovered");
      root.classList.add("has-hovered");
      if (!video) return;
      video.muted = true;
      var promise = video.play();
      if (promise && typeof promise.catch === "function") promise.catch(function () {});
    }

    slides.forEach(function (slide) {
      slide.addEventListener("mouseenter", function () { playVideo(slide); });
      slide.addEventListener("mouseleave", function () { stopVideo(slide); });
      slide.addEventListener("focusin", function () { playVideo(slide); });
      slide.addEventListener("focusout", function (event) {
        if (!slide.contains(event.relatedTarget)) stopVideo(slide);
      });
    });

    arrows.forEach(function (arrow) {
      arrow.addEventListener("click", function () {
        goToPage(activePage + parseInt(arrow.dataset.direction || "1", 10));
        restartAutoplay();
      });
    });

    root.addEventListener("mouseenter", stopAutoplay);
    root.addEventListener("mouseleave", startAutoplay);
    root.addEventListener("focusin", stopAutoplay);
    root.addEventListener("focusout", function (event) {
      if (!root.contains(event.relatedTarget)) startAutoplay();
    });

    document.addEventListener("visibilitychange", function () {
      if (document.hidden) stopAutoplay();
      else startAutoplay();
    });

    viewport.addEventListener("scroll", function () {
      window.clearTimeout(scrollTimer);
      scrollTimer = window.setTimeout(function () {
        if (pendingLoopReset !== null) normalizeLoopPosition();
        else updateNavigation();
      }, 120);
    }, { passive: true });

    viewport.addEventListener("scrollend", normalizeLoopPosition);

    if (dragEnabled) {
      viewport.addEventListener("pointerdown", function (event) {
        if (event.pointerType === "mouse" && event.button !== 0) return;
        pointer = {
          id: event.pointerId,
          x: event.clientX,
          scrollLeft: viewport.scrollLeft,
          page: loop ? rawCurrentPage() : currentPage(),
        };
        stopAutoplay();
        viewport.classList.add("is-dragging");
        viewport.setPointerCapture(event.pointerId);
      });

      viewport.addEventListener("pointermove", function (event) {
        if (!pointer || pointer.id !== event.pointerId) return;
        viewport.scrollLeft = pointer.scrollLeft - (event.clientX - pointer.x);
      });

      function endDrag(event) {
        if (!pointer || pointer.id !== event.pointerId) return;
        var drag = pointer;
        var pageDistance = Math.max(1, slideStep() * scrollBy);
        var displacement = viewport.scrollLeft - drag.scrollLeft;
        var pageDelta = displacement / pageDistance;
        var targetPage = drag.page;

        if (Math.abs(pageDelta) >= dragThreshold) {
          var pagesMoved = Math.max(1, Math.round(Math.abs(pageDelta)));
          targetPage += pageDelta > 0 ? pagesMoved : -pagesMoved;
        }

        pointer = null;
        viewport.classList.remove("is-dragging");
        goToPage(targetPage);
        startAutoplay();
      }

      viewport.addEventListener("pointerup", endDrag);
      viewport.addEventListener("pointercancel", endDrag);
    }

    viewport.addEventListener("keydown", function (event) {
      if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") return;
      event.preventDefault();
      goToPage(activePage + (event.key === "ArrowLeft" ? -1 : 1));
      restartAutoplay();
    });

    if (window.ResizeObserver) {
      new ResizeObserver(function () {
        var page = activePage;
        syncGeometry();
        syncLoopBase();
        jumpTo(targetForPage(page));
        buildDots();
      }).observe(viewport);
    } else {
      window.addEventListener("resize", function () {
        var page = activePage;
        syncGeometry();
        syncLoopBase();
        jumpTo(targetForPage(page));
        buildDots();
      }, { passive: true });
    }

    syncGeometry();
    syncLoopBase();
    jumpTo(targetForPage(0));
    buildDots();
    updateActiveSlide();
    startAutoplay();
  }

  function boot() {
    Array.prototype.forEach.call(document.querySelectorAll(".df-bhvc"), init);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot, { once: true });
  } else {
    boot();
  }

  document.addEventListener("et_builder_api_ready", boot);
  window.setTimeout(boot, 500);
})();
