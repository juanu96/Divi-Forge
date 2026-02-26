(function () {
  const CLOSE_TIMEOUT_MS = 380;

  function syncWrapperState(wrapper) {
    if (!wrapper) return;
    const hasOpen = !!wrapper.querySelector(".df-tour-acc__trigger[aria-expanded='true']");
    wrapper.classList.toggle("has-open", hasOpen);
  }

  function openPanel(panel) {
    if (!panel) return;
    const item = panel.closest(".df-tour-acc__item");
    const wrapper = panel.closest(".df-tour-acc");

    panel.hidden = false;
    panel.setAttribute("aria-hidden", "false");
    requestAnimationFrame(() => {
      panel.classList.add("is-open");
      if (item) item.classList.add("is-open");
      syncWrapperState(wrapper);
    });
  }

  function closePanel(panel) {
    if (!panel) return;
    const item = panel.closest(".df-tour-acc__item");
    const wrapper = panel.closest(".df-tour-acc");

    panel.classList.remove("is-open");
    panel.setAttribute("aria-hidden", "true");
    if (item) item.classList.remove("is-open");
    syncWrapperState(wrapper);

    window.setTimeout(() => {
      if (!panel.classList.contains("is-open")) {
        panel.hidden = true;
      }
    }, CLOSE_TIMEOUT_MS);
  }

  function openItem(btn) {
    const panelId = btn.getAttribute("aria-controls");
    const panel = panelId ? document.getElementById(panelId) : null;
    if (!panel) return;
    btn.setAttribute("aria-expanded", "true");
    openPanel(panel);
  }

  function closeOthers(wrapper, exceptBtn) {
    const allowMultiple = wrapper?.dataset?.allowMultiple === "1";
    if (allowMultiple) return;

    wrapper.querySelectorAll(".df-tour-acc__trigger[aria-expanded='true']").forEach((btn) => {
      if (btn === exceptBtn) return;
      const panelId = btn.getAttribute("aria-controls");
      const panel = panelId ? document.getElementById(panelId) : null;
      btn.setAttribute("aria-expanded", "false");
      closePanel(panel);
    });
  }

  function initAccordion(wrapper) {
    if (!wrapper || wrapper.dataset.dfInit === "1") return;
    wrapper.dataset.dfInit = "1";

    const openFirst = wrapper.dataset.openFirst === "1";
    if (!openFirst) return;

    const hasOpen = wrapper.querySelector(".df-tour-acc__trigger[aria-expanded='true']");
    if (hasOpen) return;

    const firstBtn = wrapper.querySelector(".df-tour-acc__trigger");
    if (firstBtn) {
      closeOthers(wrapper, firstBtn);
      openItem(firstBtn);
      return;
    }

    syncWrapperState(wrapper);
  }

  function initAll() {
    document.querySelectorAll(".df-tour-acc").forEach((wrapper) => {
      initAccordion(wrapper);
      syncWrapperState(wrapper);
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initAll);
  } else {
    initAll();
  }

  document.addEventListener("click", function (e) {
    const btn = e.target.closest(".df-tour-acc__trigger");
    if (!btn) return;

    const wrapper = btn.closest(".df-tour-acc");
    if (!wrapper) return;

    const panelId = btn.getAttribute("aria-controls");
    const panel = panelId ? document.getElementById(panelId) : null;
    if (!panel) return;

    const isOpen = btn.getAttribute("aria-expanded") === "true";

    closeOthers(wrapper, btn);

    if (isOpen) {
      btn.setAttribute("aria-expanded", "false");
      closePanel(panel);
      return;
    }

    openItem(btn);
  });

  const observer = new MutationObserver(function () {
    initAll();
  });
  observer.observe(document.documentElement, { childList: true, subtree: true });
})();
