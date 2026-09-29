(function () {
  function init(root) {
    if (!root || root.dataset.dfBatReady === "1") return;
    root.dataset.dfBatReady = "1";

    if (root.dataset.animationEnabled !== "on") {
      root.classList.add("is-visible");
      return;
    }

    var threshold = parseFloat(root.dataset.animationThreshold || "0.25");
    threshold = Math.max(0, Math.min(1, Number.isFinite(threshold) ? threshold : 0.25));
    var replay = root.dataset.animationReplay === "on";

    if (!("IntersectionObserver" in window)) {
      root.classList.add("is-visible");
      return;
    }

    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          root.classList.add("is-visible");
          if (!replay) observer.unobserve(root);
        } else if (replay) {
          root.classList.remove("is-visible");
        }
      });
    }, { threshold: threshold });

    observer.observe(root);
  }

  function boot(scope) {
    var context = scope && scope.querySelectorAll ? scope : document;
    if (context.matches && context.matches(".df-bat")) init(context);
    Array.prototype.forEach.call(context.querySelectorAll(".df-bat"), init);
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
