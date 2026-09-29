(function () {
  function init(root) {
    if (!root || root.dataset.dfPhsReady === "1") return;

    var slides = Array.prototype.slice.call(root.querySelectorAll(".df-phs__slide"));
    if (slides.length < 2) return;

    root.dataset.dfPhsReady = "1";

    var dots = Array.prototype.slice.call(root.querySelectorAll(".df-phs__dot"));
    var arrows = Array.prototype.slice.call(root.querySelectorAll(".df-phs__arrow"));
    var autoplay = root.dataset.autoplay === "on";
    var interval = parseInt(root.dataset.interval || "5200", 10);
    var active = Math.max(0, slides.findIndex(function (slide) {
      return slide.classList.contains("is-active");
    }));
    var timer = null;
    var transitionTimer = null;
    var lastSolidBackground = window.getComputedStyle(root).getPropertyValue("--df-phs-active-slide-bg").trim() || "transparent";
    var lastBackgroundImage = window.getComputedStyle(root).getPropertyValue("--df-phs-active-slide-bg-image").trim() || "none";

    function hasUsableBackground(value) {
      value = String(value || "").trim().toLowerCase();
      return value !== "" && value !== "transparent" && value !== "rgba(0, 0, 0, 0)" && value !== "rgba(0,0,0,0)";
    }

    function syncRootBackground() {
      var slide = slides[active];
      if (!slide) return;

      var style = window.getComputedStyle(slide);
      var color = style.getPropertyValue("--df-phs-slide-bg").trim();
      var image = style.getPropertyValue("--df-phs-slide-bg-image").trim();

      if (hasUsableBackground(color)) {
        lastSolidBackground = color;
      }

      if (hasUsableBackground(image) && image !== "none") {
        lastBackgroundImage = image;
      } else if (image === "none") {
        lastBackgroundImage = "none";
      }

      root.style.setProperty("--df-phs-active-slide-bg", hasUsableBackground(color) ? color : lastSolidBackground);
      root.style.setProperty("--df-phs-active-slide-bg-image", hasUsableBackground(image) ? image : lastBackgroundImage);
    }

    function show(index) {
      var next = (index + slides.length) % slides.length;
      if (next === active) return;

      var previous = active;
      active = next;

      if (transitionTimer) {
        window.clearTimeout(transitionTimer);
        transitionTimer = null;
      }

      slides.forEach(function (slide, slideIndex) {
        var selected = slideIndex === active;
        var leaving = slideIndex === previous;

        slide.classList.remove("is-entering");
        slide.classList.toggle("is-leaving", leaving && !selected);
        slide.classList.toggle("is-active", selected);
        slide.setAttribute("aria-hidden", selected ? "false" : "true");
      });

      var nextSlide = slides[active];
      if (nextSlide) {
        void nextSlide.offsetWidth;
        nextSlide.classList.add("is-entering");
      }

      syncRootBackground();

      transitionTimer = window.setTimeout(function () {
        slides.forEach(function (slide) {
          slide.classList.remove("is-leaving", "is-entering");
        });
        transitionTimer = null;
      }, 1350);

      dots.forEach(function (dot, dotIndex) {
        dot.classList.toggle("is-active", dotIndex === active);
      });
    }

    function stop() {
      if (timer) {
        window.clearInterval(timer);
        timer = null;
      }
    }

    function start() {
      stop();
      if (!autoplay) return;
      timer = window.setInterval(function () {
        show(active + 1);
      }, Math.max(interval, 1000));
    }

    arrows.forEach(function (arrow) {
      arrow.addEventListener("click", function () {
        arrow.classList.remove("is-animating");
        void arrow.offsetWidth;
        arrow.classList.add("is-animating");
        window.setTimeout(function () {
          arrow.classList.remove("is-animating");
        }, 560);

        show(active + parseInt(arrow.dataset.direction || "1", 10));
        start();
      });
    });

    dots.forEach(function (dot) {
      dot.addEventListener("click", function () {
        show(parseInt(dot.dataset.slideTo || "0", 10));
        start();
      });
    });

    root.addEventListener("mouseenter", stop);
    root.addEventListener("mouseleave", start);
    root.addEventListener("focusin", stop);
    root.addEventListener("focusout", start);

    slides.forEach(function (slide, slideIndex) {
      slide.classList.toggle("is-active", slideIndex === active);
      slide.setAttribute("aria-hidden", slideIndex === active ? "false" : "true");
    });

    syncRootBackground();
    start();
  }

  function boot() {
    Array.prototype.forEach.call(document.querySelectorAll(".df-phs"), init);
  }

  function setLineText(element, value) {
    if (!element) return;

    element.textContent = "";
    String(value || "").split(/\r?\n/).forEach(function (line, index) {
      if (index > 0) element.appendChild(document.createElement("br"));
      element.appendChild(document.createTextNode(line));
    });
  }

  function fieldValue(parentDoc, name) {
    var field = parentDoc.querySelector(
      "[id*='-" + name + "-innerContent'], [id*='_" + name + "-innerContent']"
    );

    if (!field) return null;

    return field.value !== undefined && field.value !== ""
      ? field.value
      : (field.getAttribute("placeholder") || "");
  }

  function cssImageValue(value) {
    value = String(value || "").trim();
    if (!value || !/^https?:\/\//i.test(value)) return "none";
    return "url(\"" + value.replace(/["\\]/g, "\\$&") + "\")";
  }

  function closestText(element, depth) {
    var node = element;
    var text = "";
    for (var i = 0; node && i < depth; i += 1) {
      text = String(node.textContent || "");
      if (text) return text;
      node = node.parentElement;
    }
    return "";
  }

  function nativeBackgroundPanelValue(parentDoc, kind) {
    var inputs = Array.prototype.slice.call(parentDoc.querySelectorAll("input, textarea"));
    var matcher = kind === "image"
      ? /background\s+image|background.*url|image/i
      : /background\s+color|background/i;
    var valueMatcher = kind === "image"
      ? /^https?:\/\//i
      : /^(#[0-9a-f]{3,8}|rgba?\([^)]+\)|hsla?\([^)]+\)|var\([^)]+\)|[a-z]+)$/i;

    for (var i = 0; i < inputs.length; i += 1) {
      var input = inputs[i];
      var meta = [
        input.id,
        input.name,
        input.getAttribute("aria-label"),
        input.getAttribute("placeholder"),
        closestText(input.parentElement, 4),
      ].join(" ");
      var value = String(input.value || "").trim();

      if (!matcher.test(meta) || !valueMatcher.test(value)) continue;
      return value;
    }

    if (kind === "image") {
      var images = Array.prototype.slice.call(parentDoc.querySelectorAll("img"));
      for (var j = 0; j < images.length; j += 1) {
        var img = images[j];
        var imageMeta = [
          img.alt,
          img.title,
          closestText(img.parentElement, 5),
        ].join(" ");
        var src = String(img.currentSrc || img.src || "").trim();
        if (/background/i.test(imageMeta) && /^https?:\/\//i.test(src)) return src;
      }
    }

    return null;
  }

  function syncBuilderChildPanel() {
    if (!document.body.classList.contains("et-fb") || window.parent === window) return;

    var parentDoc = null;
    try {
      parentDoc = window.parent.document;
    } catch (error) {
      return;
    }

    if (!parentDoc || !/Product Hero Slide/.test(parentDoc.body.textContent || "")) return;

    var values = {
      eyebrow: fieldValue(parentDoc, "eyebrow"),
      headline: fieldValue(parentDoc, "headline"),
      script: fieldValue(parentDoc, "script"),
      productTitle: fieldValue(parentDoc, "product_title"),
      buttonText: fieldValue(parentDoc, "button_text"),
      buttonUrl: fieldValue(parentDoc, "button_url"),
      backgroundColor: fieldValue(parentDoc, "background_color") || nativeBackgroundPanelValue(parentDoc, "color"),
      backgroundImage: fieldValue(parentDoc, "background_image") || nativeBackgroundPanelValue(parentDoc, "image"),
    };

    Array.prototype.forEach.call(document.querySelectorAll(".df-phs"), function (root) {
      var slide = root.querySelector(".df-phs__slide.is-active") || root.querySelector(".df-phs__slide");
      if (!slide) return;

      if (values.eyebrow !== null) setLineText(slide.querySelector(".df-phs__eyebrow"), values.eyebrow);
      if (values.headline !== null) setLineText(slide.querySelector(".df-phs__headline"), values.headline);
      if (values.script !== null) setLineText(slide.querySelector(".df-phs__script"), values.script);
      if (values.productTitle !== null) setLineText(slide.querySelector(".df-phs__product-title"), values.productTitle);
      if (values.backgroundColor !== null) slide.style.setProperty("--df-phs-slide-bg", values.backgroundColor || "transparent");
      if (values.backgroundImage !== null) {
        slide.style.setProperty("--df-phs-slide-bg-image", cssImageValue(values.backgroundImage));
      }

      var rootStyle = window.getComputedStyle(slide);
      root.style.setProperty(
        "--df-phs-active-slide-bg",
        rootStyle.getPropertyValue("--df-phs-slide-bg").trim() || "transparent"
      );
      root.style.setProperty(
        "--df-phs-active-slide-bg-image",
        rootStyle.getPropertyValue("--df-phs-slide-bg-image").trim() || "none"
      );

      var button = slide.querySelector(".df-phs__button");
      if (button) {
        var label = button.querySelector("span:first-child");
        if (values.buttonText !== null && label) setLineText(label, values.buttonText);
        if (values.buttonUrl !== null) button.setAttribute("href", values.buttonUrl || "#");
      }
    });
  }

  function bootBuilderLiveSync() {
    if (!document.body.classList.contains("et-fb") || window.parent === window || window.__dfPhsLiveSyncReady) return;

    var parentDoc = null;
    try {
      parentDoc = window.parent.document;
    } catch (error) {
      return;
    }

    if (!parentDoc) return;

    window.__dfPhsLiveSyncReady = true;
    parentDoc.addEventListener("input", syncBuilderChildPanel, true);
    parentDoc.addEventListener("change", syncBuilderChildPanel, true);
    window.setInterval(syncBuilderChildPanel, 700);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      boot();
      bootBuilderLiveSync();
    });
  } else {
    boot();
    bootBuilderLiveSync();
  }

  document.addEventListener("et_builder_api_ready", boot);
  window.setTimeout(boot, 500);
})();
