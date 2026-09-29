(function () {
  if (!window.DiviForgeD5 || !Array.isArray(window.DiviForgeD5.modules)) return;

  function translated(key, fallback) {
    return (window.DiviForgeD5.i18n && window.DiviForgeD5.i18n[key]) || fallback;
  }

  function getHooks() {
    return window.wp && window.wp.hooks
      ? window.wp.hooks
      : window.vendor && window.vendor.wp && window.vendor.wp.hooks;
  }

  function getReact() {
    return window.React || (window.wp && window.wp.element) || null;
  }

  function getReactDOM() {
    return window.ReactDOM || (window.wp && window.wp.element && window.wp.element.createPortal ? window.wp.element : null);
  }

  function getModuleLibrary() {
    return window.divi && window.divi.moduleLibrary;
  }

  function getDiviModule() {
    return window.divi && window.divi.module;
  }

  function isVisualBuilder() {
    return document.body.classList.contains("et-fb") || /[?&]et_fb=1/.test(window.location.search);
  }

  function injectPreviewStyles() {
    if (!isVisualBuilder() || document.getElementById("divi-forge-d5-preview-styles")) return;

    var style = document.createElement("style");
    style.id = "divi-forge-d5-preview-styles";
    style.textContent = [
      ".divi-forge-d5-preview { pointer-events: auto !important; }",
      ".divi-forge-d5-preview * { pointer-events: none !important; }",
      ".divi-forge-d5-preview [data-df-nested-slot] [data-id] { pointer-events: auto !important; }",
      ".divi-forge-d5-preview [data-df-nested-slot] [data-id] * { pointer-events: none !important; }",
      ".divi-forge-d5-preview [data-df-nested-slot] [data-id] > .divi-forge-d5-preview > * { pointer-events: auto !important; }",
      ".divi-forge-d5-preview [data-df-nested-slot] [data-id] > .et-vb-module-options, .divi-forge-d5-preview [data-df-nested-slot] [data-id] > .et-vb-module-options * { pointer-events: auto !important; }",
      ".divi-forge-d5-preview .df-d5-nested-slot [data-id] { pointer-events: auto !important; }",
      ".divi-forge-d5-preview .df-d5-nested-slot [data-id] * { pointer-events: none !important; }",
      ".divi-forge-d5-preview .df-d5-nested-slot [data-id] > .et-vb-module-options, .divi-forge-d5-preview .df-d5-nested-slot [data-id] > .et-vb-module-options * { pointer-events: auto !important; }",
    ].join("");
    document.head.appendChild(style);
  }

  function fieldComponent(type) {
    if (type === "textarea") return "divi/textarea";
    if (type === "richtext") return "divi/richtext";
    if (type === "upload" || type === "image") return "divi/upload";
    if (type === "color" || type === "color-alpha") return "divi/color-picker";
    if (type === "range") return "divi/range";
    if (type === "select") return "divi/select";
    if (type === "yes_no" || type === "toggle" || type === "yes_no_button") return "divi/toggle";
    return "divi/text";
  }

  function groupLabel(slug) {
    var labels = {
      mainContent: "Content",
      main_content: "Content",
      sizing: "Sizing",
      text: "Text",
      button: "Button",
      navigation: "Navigation",
      image: "Image",
      df_phs_layout: "Hero Layout",
      df_phs_text: "Global Text",
      df_phs_button: "Global Button",
      df_phs_navigation: "Global Navigation",
      df_phs_images: "Global Images",
      df_phs_slide_background: "Slide Background",
      df_phs_slide_text: "Slide Text",
      df_phs_slide_button: "Slide Button",
      df_phs_slide_images: "Slide Images",
    };

    if (labels[slug]) return labels[slug];

    return String(slug || "Content")
      .replace(/[_-]+/g, " ")
      .replace(/\b\w/g, function (letter) { return letter.toUpperCase(); });
  }

  function upperFirst(value) {
    value = String(value || "");
    return value.charAt(0).toUpperCase() + value.slice(1);
  }

  function camelize(value) {
    return String(value || "")
      .replace(/[^a-zA-Z0-9]+(.)/g, function (_, chr) {
        return String(chr || "").toUpperCase();
      })
      .replace(/^[A-Z]/, function (chr) {
        return chr.toLowerCase();
      });
  }

  function fontSelector(fontDef) {
    var selector = "";
    if (!fontDef || !fontDef.css) return "";
    if (typeof fontDef.css.main === "string") selector = fontDef.css.main;
    if (fontDef.css.main && typeof fontDef.css.main === "object") {
      selector = fontDef.css.main.font || fontDef.css.main.main || "";
    }
    return String(selector || "").replace(/%%order_class%%/g, "{{selector}}");
  }

  function buttonSelector(buttonDef) {
    var selector = "";
    if (!buttonDef || !buttonDef.css) return "";
    if (typeof buttonDef.css.main === "string") selector = buttonDef.css.main;
    if (buttonDef.css.main && typeof buttonDef.css.main === "object") {
      selector = buttonDef.css.main.button || buttonDef.css.main.main || "";
    }
    return String(selector || "").replace(/%%order_class%%/g, "{{selector}}");
  }

  function advancedStyleAttrNames(moduleDef) {
    var names = ["module"];
    var advancedFonts = moduleDef.advanced && moduleDef.advanced.fonts ? moduleDef.advanced.fonts : {};
    var advancedButtons = moduleDef.advanced && moduleDef.advanced.button ? moduleDef.advanced.button : {};

    Object.keys(advancedFonts || {}).forEach(function (key) {
      var attrName = camelize(key);
      if (attrName && names.indexOf(attrName) === -1 && fontSelector(advancedFonts[key])) {
        names.push(attrName);
      }
    });

    Object.keys(advancedButtons || {}).forEach(function (key) {
      var attrName = camelize(key);
      if (attrName && names.indexOf(attrName) === -1 && buttonSelector(advancedButtons[key])) {
        names.push(attrName);
      }
    });

    return names;
  }

  function moduleClassnames(args) {
    var diviModule = getDiviModule();
    var elementClassnames = diviModule && diviModule.elementClassnames;
    var classnamesInstance = args && args.classnamesInstance;
    var attrs = args && args.attrs;

    if (!elementClassnames || !classnamesInstance || typeof classnamesInstance.add !== "function") return;

    classnamesInstance.add(elementClassnames({
      attrs: attrs && attrs.module && attrs.module.decoration ? attrs.module.decoration : {},
    }));
  }

  function makeStylesComponent(React, moduleDef) {
    return function StylesComponent(props) {
      var diviModule = getDiviModule();
      var StyleContainer = diviModule && diviModule.StyleContainer;
      var elements = props && props.elements;

      if (!StyleContainer || !elements || typeof elements.style !== "function") return null;

      var styles = advancedStyleAttrNames(moduleDef).map(function (attrName) {
        var defaultPrintedStyleAttrs = props && props.defaultPrintedStyleAttrs
          ? props.defaultPrintedStyleAttrs
          : {};
        var attrDefaults = defaultPrintedStyleAttrs[attrName]
          && defaultPrintedStyleAttrs[attrName].decoration
          ? defaultPrintedStyleAttrs[attrName].decoration
          : {};
        var args = {
          attrName: attrName,
          styleProps: {
            defaultPrintedStyleAttrs: attrDefaults,
          },
        };

        if (attrName === "module") {
          args.styleProps.disabledOn = {
            disabledModuleVisibility: props.settings && props.settings.disabledModuleVisibility,
          };
        }

        return elements.style(args);
      });

      return React.createElement(
        StyleContainer,
        {
          mode: props.mode,
          state: props.state,
          noStyleTag: props.noStyleTag,
        },
        styles
      );
    };
  }

  function makeScriptDataComponent(React) {
    return function ScriptDataComponent(props) {
      var elements = props && props.elements;

      if (!elements || typeof elements.scriptData !== "function") return null;

      return React.createElement(React.Fragment, null, elements.scriptData({ attrName: "module" }));
    };
  }

  function panelName(tabSlug) {
    if (tabSlug === "advanced") return "advanced";
    if (tabSlug === "design") return "design";
    return "content";
  }

  function attrValue(value, fallback) {
    if (value === undefined || value === null) return fallback;
    if (typeof value === "string" || typeof value === "number" || typeof value === "boolean") return value;

    var paths = [
      ["innerContent", "desktop", "value"],
      ["url", "desktop", "value"],
      ["value", "desktop", "value"],
      ["desktop", "value"],
      ["value"],
    ];

    for (var i = 0; i < paths.length; i += 1) {
      var node = value;
      for (var j = 0; j < paths[i].length; j += 1) {
        node = node && node[paths[i][j]];
      }
      if (node !== undefined && node !== null) return attrValue(node, fallback);
    }

    if (value.src !== undefined && value.src !== null) return value.src;
    if (value.url !== undefined && value.url !== null) return value.url;

    return fallback;
  }

  function firstScalar(value) {
    if (value === undefined || value === null) return null;
    if (typeof value === "string" || typeof value === "number" || typeof value === "boolean") return String(value);
    if (Array.isArray(value)) {
      for (var i = 0; i < value.length; i += 1) {
        var arrayFound = firstScalar(value[i]);
        if (arrayFound !== null) return arrayFound;
      }
      return null;
    }
    if (typeof value === "object") {
      var keys = Object.keys(value);
      for (var j = 0; j < keys.length; j += 1) {
        var found = firstScalar(value[keys[j]]);
        if (found !== null) return found;
      }
    }
    return null;
  }

  function findBackgroundColor(value) {
    if (!value || typeof value !== "object") return "";

    var keys = Object.keys(value);
    for (var i = 0; i < keys.length; i += 1) {
      var key = String(keys[i] || "").toLowerCase();
      if (key.indexOf("color") !== -1) {
        var candidate = firstScalar(value[keys[i]]);
        if (candidate && /^(#[0-9a-f]{3,8}|rgba?\([^)]+\)|hsla?\([^)]+\)|var\([^)]+\)|[a-z]+)$/i.test(candidate.trim())) {
          return candidate.trim();
        }
      }
    }

    for (var j = 0; j < keys.length; j += 1) {
      var found = findBackgroundColor(value[keys[j]]);
      if (found) return found;
    }

    return "";
  }

  function findBackgroundImage(value) {
    if (!value || typeof value !== "object") return "";

    var keys = Object.keys(value);
    for (var i = 0; i < keys.length; i += 1) {
      var key = String(keys[i] || "").toLowerCase();
      if (["url", "src", "image", "backgroundimage", "background_image"].indexOf(key) !== -1 || key.indexOf("backgroundimage") !== -1) {
        var candidate = firstScalar(value[keys[i]]);
        if (candidate && (/^https?:\/\//i.test(candidate.trim()) || candidate.trim().indexOf("/") === 0)) {
          return candidate.trim();
        }
      }
    }

    for (var j = 0; j < keys.length; j += 1) {
      var found = findBackgroundImage(value[keys[j]]);
      if (found) return found;
    }

    return "";
  }

  function nativeBackgroundAttrs(sourceAttrs) {
    var background = sourceAttrs
      && sourceAttrs.module
      && sourceAttrs.module.decoration
      && sourceAttrs.module.decoration.background;

    if (!background && sourceAttrs && sourceAttrs.background) {
      background = sourceAttrs.background;
    }

    if (!background || typeof background !== "object") return {};

    var out = {};
    var color = findBackgroundColor(background);
    var image = findBackgroundImage(background);

    if (color) out.background_color = color;
    if (image) out.background_image = image;

    return out;
  }

  function escapeShortcodeAttr(value) {
    return String(value === undefined || value === null ? "" : value)
      .replace(/&/g, "&amp;")
      .replace(/"/g, "&quot;")
      .replace(/\[/g, "&#91;")
      .replace(/\]/g, "&#93;");
  }

  function canonicalModuleName(name) {
    name = String(name || "").trim().toLowerCase();
    if (!name) return "";
    if (name.indexOf("/") >= 0) return name;
    return "divi-forge/" + name.replace(/_/g, "-");
  }

  function moduleBySlug(slug) {
    var modules = window.DiviForgeD5 && Array.isArray(window.DiviForgeD5.modules)
      ? window.DiviForgeD5.modules
      : [];
    var requestedName = canonicalModuleName(slug);

    for (var i = 0; i < modules.length; i += 1) {
      if (!modules[i]) continue;
      if (modules[i].slug === slug || modules[i].block_name === requestedName) return modules[i];
    }

    return null;
  }

  function findAttrsForId(source, id, depth) {
    if (!source || !id || depth > 6) return null;

    if (source[id]) {
      return source[id].attrs || source[id];
    }

    if (source.attrs && (source.id === id || source.clientId === id)) {
      return source.attrs;
    }

    if (Array.isArray(source)) {
      for (var i = 0; i < source.length; i += 1) {
        var arrayMatch = findAttrsForId(source[i], id, depth + 1);
        if (arrayMatch) return arrayMatch;
      }
      return null;
    }

    if (typeof source === "object") {
      var keys = Object.keys(source);
      for (var j = 0; j < keys.length; j += 1) {
        var key = keys[j];
        if (key === "parentAttrs" || key === "parentDefaultAttrs" || key === "siteSettings" || key === "pageSettings") continue;
        var match = findAttrsForId(source[key], id, depth + 1);
        if (match) return match;
      }
    }

    return null;
  }

  function liveChildrenContent(moduleDef, props) {
    if (!moduleDef || !Array.isArray(moduleDef.allowed_child_types) || !moduleDef.allowed_child_types.length) return "";
    if (!props || !Array.isArray(props.childrenIds) || !props.childrenIds.length) return "";

    var childName = moduleDef.allowed_child_types[0];
    var childDef = moduleBySlug(childName);
    if (!childDef) return "";
    var childSlug = childDef.slug;

    return props.childrenIds.map(function (childId) {
      var sourceAttrs = findAttrsForId(props.siblingAttrs, childId, 0)
        || findAttrsForId(props.children, childId, 0)
        || findAttrsForId(props, childId, 0);
      if (!sourceAttrs) return "";

      var attrs = pickAttrs(childDef.attrs, { attrs: sourceAttrs });
      var backgroundAttrs = nativeBackgroundAttrs(sourceAttrs);
      Object.keys(backgroundAttrs).forEach(function (key) {
        attrs[key] = backgroundAttrs[key];
      });

      var shortcode = "[" + childSlug;
      Object.keys(attrs).forEach(function (key) {
        var value = attrs[key];
        if (value === undefined || value === null || typeof value === "object") return;
        shortcode += " " + key + "=\"" + escapeShortcodeAttr(value) + "\"";
      });

      return shortcode + "][/" + childSlug + "]";
    }).join("");
  }

  function pickAttrs(schema, props) {
    var out = {};
    props = props || {};
    schema = schema || {};
    var attrs = props.attrs || props;

    var breakpoint = previewBreakpoint();
    Object.keys(schema).forEach(function (key) {
      out[key] = responsiveAttrValue(attrs[key], schema[key].default, breakpoint);
    });

    return out;
  }

  function previewBreakpoint() {
    if (!isVisualBuilder()) return "desktop";
    var width = Math.max(document.documentElement.clientWidth || 0, window.innerWidth || 0);
    if (width <= 767) return "phone";
    if (width <= 980) return "tablet";
    return "desktop";
  }

  function responsiveAttrValue(value, fallback, breakpoint) {
    if (!value || typeof value !== "object") return attrValue(value, fallback);
    var source = value.innerContent || value.url || value.value || value;
    if (!source || typeof source !== "object") return attrValue(value, fallback);

    var order = breakpoint === "phone"
      ? ["phone", "tablet", "desktop"]
      : (breakpoint === "tablet" ? ["tablet", "desktop"] : ["desktop"]);
    for (var i = 0; i < order.length; i += 1) {
      var candidate = source[order[i]];
      if (candidate && candidate.value !== undefined && candidate.value !== null) {
        return attrValue(candidate.value, fallback);
      }
    }
    return attrValue(value, fallback);
  }

  function legacyFieldNames(moduleDef) {
    var names = [];
    (moduleDef.migrations || []).forEach(function (migration) {
      Object.keys((migration && migration.rename) || {}).forEach(function (key) { names.push(key); });
      Object.keys((migration && migration.responsive_merge) || {}).forEach(function (newKey) {
        var breakpoints = migration.responsive_merge[newKey] || {};
        Object.keys(breakpoints).forEach(function (breakpoint) { names.push(String(breakpoints[breakpoint])); });
      });
      ((migration && migration.remove) || []).forEach(function (key) { names.push(String(key)); });
    });
    return names;
  }

  function pickRawAttrs(moduleDef, props) {
    var out = {};
    props = props || {};
    var schema = moduleDef.attrs || {};
    var attrs = props.attrs || props;

    Object.keys(schema).concat(legacyFieldNames(moduleDef)).concat(["dfSchemaVersion"]).forEach(function (key) {
      if (attrs[key] !== undefined) out[key] = attrs[key];
    });

    return out;
  }

  function migrateRawAttrs(moduleDef, input) {
    var attrs = Object.assign({}, input || {});
    var target = Math.max(1, Number(moduleDef.schema_version || 1));
    var current = Math.max(1, Number(attrValue(attrs.dfSchemaVersion, 1)) || 1);
    var migrations = Array.isArray(moduleDef.migrations) ? moduleDef.migrations : [];

    while (current < target) {
      var migration = migrations.find(function (candidate) {
        return candidate && Number(candidate.from) === current;
      });
      if (!migration) break;

      Object.keys(migration.rename || {}).forEach(function (oldKey) {
        var newKey = String(migration.rename[oldKey] || "");
        if (newKey && attrs[oldKey] !== undefined && attrs[newKey] === undefined) attrs[newKey] = attrs[oldKey];
        delete attrs[oldKey];
      });
      Object.keys(migration.defaults || {}).forEach(function (key) {
        if (attrs[key] === undefined) attrs[key] = migration.defaults[key];
      });
      Object.keys(migration.responsive_merge || {}).forEach(function (newKey) {
        var breakpoints = migration.responsive_merge[newKey] || {};
        var existing = attrs[newKey];
        var innerContent = existing && existing.innerContent
          ? Object.assign({}, existing.innerContent)
          : {};
        if (existing !== undefined && !Object.keys(innerContent).length) {
          innerContent.desktop = { value: attrValue(existing, "") };
        }
        ["desktop", "tablet", "phone"].forEach(function (breakpoint) {
          var oldKey = String(breakpoints[breakpoint] || "");
          if (!oldKey || attrs[oldKey] === undefined) return;
          if (innerContent[breakpoint] && innerContent[breakpoint].value !== undefined) return;
          innerContent[breakpoint] = { value: attrValue(attrs[oldKey], "") };
        });
        if (Object.keys(innerContent).length) attrs[newKey] = { innerContent: innerContent };
      });
      Object.keys(migration.responsive_merge || {}).forEach(function (newKey) {
        var breakpoints = migration.responsive_merge[newKey] || {};
        Object.keys(breakpoints).forEach(function (breakpoint) {
          var oldKey = String(breakpoints[breakpoint]);
          if (oldKey !== String(newKey)) delete attrs[oldKey];
        });
      });
      (migration.remove || []).forEach(function (key) { delete attrs[String(key)]; });

      var next = Number(migration.to || (current + 1));
      if (next <= current) break;
      current = next;
    }

    attrs.dfSchemaVersion = target;
    return attrs;
  }

  function pickContent(props) {
    if (!props) return "";
    return attrValue(props.content, "") || attrValue(props.attrs && props.attrs.content, "") || "";
  }

  function currentPostId() {
    if (window.et_pb_custom && window.et_pb_custom.page_id) return window.et_pb_custom.page_id;

    var match = window.location.search.match(/[?&](?:p|page_id|post)=([0-9]+)/);
    return match ? match[1] : "";
  }

  function renderViaAjax(moduleDef, attrs, rawAttrs, content, externalSignal) {
    var fd = new FormData();
    var controller = window.AbortController ? new AbortController() : null;
    var timeout = window.setTimeout(function () {
      if (controller) controller.abort();
    }, 8000);

    if (externalSignal && controller) {
      if (externalSignal.aborted) controller.abort();
      externalSignal.addEventListener("abort", function () { controller.abort(); }, { once: true });
    }

    fd.append("action", "divi_forge_render");
    fd.append("nonce", window.DiviForgeD5.renderNonce || "");
    fd.append("slug", moduleDef.slug);
    fd.append("attrs", JSON.stringify(attrs || {}));
    fd.append("raw_attrs", JSON.stringify(rawAttrs || {}));

    Object.keys(attrs || {}).forEach(function (key) {
      fd.append("attrs[" + key + "]", attrs[key]);
    });

    if (typeof content === "string") {
      fd.append("content", content);
    }

    if (
      !moduleDef.nested_elements
      && Array.isArray(moduleDef.allowed_child_types)
      && moduleDef.allowed_child_types.length
      && !content
    ) {
      fd.append("post_id", currentPostId());
    }

    return fetch(window.DiviForgeD5.ajaxUrl, {
      method: "POST",
      body: fd,
      credentials: "same-origin",
      signal: controller ? controller.signal : undefined,
    })
      .then(function (res) {
        if (!res.ok) throw new Error(translated("previewHttpError", "Preview request failed with HTTP") + " " + res.status);
        return res.json();
      })
      .then(function (json) {
        window.clearTimeout(timeout);
        if (!json || !json.success) {
          throw new Error(json && json.data && json.data.message ? json.data.message : translated("previewRenderError", "Preview render failed"));
        }
        return json.data && json.data.html ? json.data.html : "";
      })
      .catch(function (error) {
        window.clearTimeout(timeout);
        throw error;
      });
  }

  function makePreviewComponent(React) {
    function Preview(props) {
      React.Component.call(this, props);
      this.state = { html: "<div>" + translated("loading", "Loading...") + "</div>", portalTarget: null };
      this.alive = true;
      this.previewTimer = null;
      this.lastSignature = "";
      this.previewNode = null;
      this.requestController = null;
      this.requestSequence = 0;
      this.resizeTimer = null;
      this.handleViewportResize = this.handleViewportResize.bind(this);
    }

    Preview.prototype = Object.create(React.Component.prototype);
    Preview.prototype.constructor = Preview;

    Preview.prototype.componentDidMount = function () {
      this.updatePreview();
      window.addEventListener("resize", this.handleViewportResize);

      if (
        this.props.moduleDef
        && !this.props.moduleDef.nested_elements
        && Array.isArray(this.props.moduleDef.allowed_child_types)
        && this.props.moduleDef.allowed_child_types.length
      ) {
        var self = this;
        this.previewTimer = window.setInterval(function () {
          if (self.alive) self.updatePreview();
        }, 1000);
      }
    };

    Preview.prototype.componentDidUpdate = function (prevProps) {
      if (prevProps !== this.props) this.updatePreview();
      this.syncPortalTarget();
    };

    Preview.prototype.componentWillUnmount = function () {
      this.alive = false;
      window.removeEventListener("resize", this.handleViewportResize);
      if (this.resizeTimer) window.clearTimeout(this.resizeTimer);
      if (this.state.portalTarget && this.state.portalTarget.classList) {
        this.state.portalTarget.classList.remove("df-d5-nested-slot");
      }
      if (this.requestController) this.requestController.abort();
      if (this.previewTimer) {
        window.clearInterval(this.previewTimer);
        this.previewTimer = null;
      }
    };

    Preview.prototype.handleViewportResize = function () {
      var self = this;
      if (this.resizeTimer) window.clearTimeout(this.resizeTimer);
      this.resizeTimer = window.setTimeout(function () {
        self.resizeTimer = null;
        if (self.alive) self.updatePreview();
      }, 120);
    };

    Preview.prototype.updatePreview = function () {
      var moduleDef = this.props.moduleDef;
      var rawAttrs = migrateRawAttrs(moduleDef, pickRawAttrs(moduleDef, this.props));
      var attrs = pickAttrs(moduleDef.attrs, { attrs: rawAttrs });
      var content = moduleDef.nested_elements
        ? ""
        : (liveChildrenContent(moduleDef, this.props) || pickContent(this.props));
      var self = this;
      var signature = "";

      try {
        signature = JSON.stringify({ attrs: attrs, rawAttrs: rawAttrs, content: content });
      } catch (e) {
        signature = String(Date.now());
      }

      if (signature === this.lastSignature) return;
      this.lastSignature = signature;

      if (this.requestController) this.requestController.abort();
      this.requestController = window.AbortController ? new AbortController() : null;
      var requestSequence = ++this.requestSequence;

      renderViaAjax(
        moduleDef,
        attrs,
        rawAttrs,
        content,
        this.requestController ? this.requestController.signal : null
      ).then(function (html) {
        if (self.alive && requestSequence === self.requestSequence) {
          self.setState({ html: html }, function () { self.syncPortalTarget(); });
        }
      }).catch(function (error) {
        if (error && error.name === "AbortError") return;
        if (window.console && typeof window.console.error === "function") {
          window.console.error("Divi Forge preview error:", error);
        }
      });
    };

    Preview.prototype.syncPortalTarget = function () {
      if (!this.alive || !this.props.moduleDef || !this.props.moduleDef.nested_elements || !this.previewNode) return;
      var selector = this.props.moduleDef.nested_selector || "[data-df-nested-slot]";
      var target = null;
      try {
        target = this.previewNode.querySelector(selector);
      } catch (e) {
        return;
      }
      if (target && target !== this.state.portalTarget) {
        if (this.state.portalTarget && this.state.portalTarget.classList) {
          this.state.portalTarget.classList.remove("df-d5-nested-slot");
        }
        target.classList.add("df-d5-nested-slot");
        this.setState({ portalTarget: target });
      }
    };

    Preview.prototype.render = function () {
      var moduleDef = this.props.moduleDef || {};
      var slug = moduleDef.slug || "divi_forge_module";
      var moduleClassName = "et_pb_" + slug;
      var diviModule = getDiviModule();
      var ModuleContainer = diviModule && diviModule.ModuleContainer;
      var ChildModulesContainer = diviModule && diviModule.ChildModulesContainer;
      var ReactDOM = getReactDOM();
      var styleComponents = [];
      if (this.props.elements && typeof this.props.elements.styleComponents === "function") {
        advancedStyleAttrNames(moduleDef).forEach(function (attrName) {
          styleComponents.push(this.props.elements.styleComponents({ attrName: attrName }));
        }, this);
      }

      var self = this;
      var children = styleComponents.concat([
        React.createElement("div", {
          className: "et_pb_module_inner divi-forge-d5-preview",
          ref: function (node) { self.previewNode = node; },
          dangerouslySetInnerHTML: { __html: this.state.html },
        }),
      ]);

      if (moduleDef.nested_elements && ChildModulesContainer && this.props.childrenIds) {
        var nested = React.createElement(ChildModulesContainer, {
          ids: this.props.childrenIds,
          isLooped: this.props.isLooped,
          loopIndex: this.props.loopIndex,
          canvasId: this.props.canvasId,
        });

        if (this.props.elements && typeof this.props.elements.render === "function") {
          nested = this.props.elements.render({
            attrName: "content",
            children: nested,
            allowEmptyValue: true,
          });
        }

        if (ReactDOM && typeof ReactDOM.createPortal === "function" && this.state.portalTarget) {
          children.push(ReactDOM.createPortal(nested, this.state.portalTarget));
        } else {
          children.push(nested);
        }
      }

      if (ModuleContainer) {
        var containerProps = {};
        Object.keys(this.props || {}).forEach(function (key) {
          if (key === "moduleDef") return;
          containerProps[key] = this.props[key];
        }, this);

        containerProps.moduleClassName = moduleClassName;
        containerProps.name = this.props.name;
        containerProps.stylesComponent = makeStylesComponent(React, moduleDef);
        containerProps.scriptDataComponent = makeScriptDataComponent(React);
        containerProps.classnamesFunction = moduleClassnames;

        return React.createElement(ModuleContainer, containerProps, children);
      }

      return React.createElement("div", {
        className: "divi-forge-d5-preview et_pb_module et_flex_module " + moduleClassName + " " + slug,
        dangerouslySetInnerHTML: { __html: this.state.html },
      });
    };

    return Preview;
  }

  function fieldComponentProps(field) {
    var props = {};
    field = field || {};

    if (field.type === "select" && field.options && typeof field.options === "object") {
      props.options = {};
      Object.keys(field.options).forEach(function (value) {
        props.options[value] = { label: String(field.options[value]) };
      });
    }

    if (field.type === "range") {
      var settings = field.range_settings || {};
      if (settings.min !== undefined && settings.min !== "") {
        props.min = Number(settings.min);
        props.minLimit = Number(settings.min);
      }
      if (settings.max !== undefined && settings.max !== "") {
        props.max = Number(settings.max);
        props.maxLimit = Number(settings.max);
      }
      if (settings.step !== undefined && settings.step !== "") props.step = Number(settings.step);

      if (field.unitless) {
        props.allowedUnits = [];
        props.defaultUnit = "";
      } else if (Array.isArray(field.allowed_units)) {
        props.allowedUnits = field.allowed_units.slice();
      }

      var unitMatch = String(field.default || "").match(/[a-z%]+$/i);
      if (!field.unitless && unitMatch) props.defaultUnit = unitMatch[0];
    }

    return props;
  }

  function dynamicContentFeature(field) {
    if (field.dynamic_content === false) return false;
    if (field.dynamic_content && typeof field.dynamic_content === "object") return field.dynamic_content;
    if (typeof field.dynamic_content === "string") return { type: field.dynamic_content };

    var types = {
      text: "text",
      textarea: "text",
      richtext: "text",
      upload: "image",
      image: "image",
    };
    return types[field.type] ? { type: types[field.type] } : false;
  }

  function buildAttributes(moduleDef) {
    var attributes = {
      module: {
        type: "object",
        selector: "{{selector}}",
        default: {
          meta: {
            adminLabel: {
              desktop: {
                value: moduleDef.name,
              },
            },
          },
        },
        settings: {
          meta: {
            meta: {},
          },
          decoration: {
            layout: {},
            animation: {},
            attributes: {},
            background: {},
            border: {},
            boxShadow: {},
            conditions: {},
            disabledOn: {},
            filters: {},
            interactions: {},
            overflow: {},
            order: {},
            position: {},
            scroll: {},
            sizing: {},
            spacing: {},
            sticky: {},
            transform: {},
            transition: {},
            zIndex: {},
          },
          advanced: {
            elements: {},
            html: {},
            link: {},
            loop: {},
            text: {},
          },
        },
      },
      dfSchemaVersion: {
        type: "object",
        default: {
          innerContent: {
            desktop: {
              value: 1,
            },
          },
        },
        settings: {},
      },
    };

    legacyFieldNames(moduleDef).forEach(function (key) {
      if (!attributes[key]) attributes[key] = { type: "object", settings: {} };
    });

    if (moduleDef.nested_elements) {
      attributes.module.settings.advanced.elements = {
        groupType: "group-item",
        item: {
          groupSlug: "contentElements",
          priority: 5,
          render: true,
          component: {
            type: "group",
            name: "divi/elements",
            props: {
              grouped: false,
              supportsStructureTemplates: false,
            },
          },
        },
      };

      attributes.content = {
        type: "object",
        selector: "{{selector}} " + (moduleDef.nested_selector || "[data-df-nested-slot]"),
        tagName: moduleDef.nested_tag_name || "div",
        elementType: "content",
        settings: {},
      };
    }

    Object.keys(moduleDef.attrs || {}).forEach(function (key, index) {
      var field = moduleDef.attrs[key] || {};
      attributes[key] = {
        type: "object",
        selector: "{{selector}}",
        default: {
          innerContent: {
            desktop: {
              value: field.default || "",
            },
          },
        },
        settings: {
          innerContent: {
            groupType: "group-item",
            item: {
              groupSlug: field.toggle_slug || "mainContent",
              priority: (index + 1) * 10,
              render: true,
              attrName: key + ".innerContent",
              label: field.label || key,
              description: field.description || "",
              category: field.category || "content",
              features: {
                dynamicContent: dynamicContentFeature(field),
                responsive: field.responsive !== false && moduleDef.responsive_fields !== false,
                hover: field.hover === true,
                sticky: field.sticky === true,
                preset: panelName(field.tab_slug),
              },
              component: {
                name: fieldComponent(field.type),
                type: "field",
                props: fieldComponentProps(field),
              },
            },
          },
        },
      };
    });

    var advancedFonts = moduleDef.advanced && moduleDef.advanced.fonts ? moduleDef.advanced.fonts : {};
    Object.keys(advancedFonts || {}).forEach(function (key, index) {
      var fontDef = advancedFonts[key] || {};
      var attrName = camelize(key);
      var label = fontDef.label || groupLabel(key);
      var groupLabelText = fontDef.group_label || label;
      var groupSlug = fontDef.group_slug || ("design" + upperFirst(attrName) + "Text");
      var selector = fontSelector(fontDef);

      if (!selector) return;

      if (!attributes[attrName]) {
        attributes[attrName] = {
          type: "object",
          selector: selector,
          settings: {},
        };
      } else {
        attributes[attrName].selector = attributes[attrName].selector || selector;
      }

      attributes[attrName].settings = attributes[attrName].settings || {};
      attributes[attrName].settings.decoration = attributes[attrName].settings.decoration || {};
      attributes[attrName].settings.decoration.font = {
        groupType: "group-item",
        item: {
          groupSlug: groupSlug,
          priority: fontDef.priority || 10,
          render: true,
          attrName: attrName + ".decoration.font",
          label: label,
          groupName: groupSlug,
          groupLabel: groupLabelText,
          component: {
            type: "group",
            name: "divi/font",
            props: {
              grouped: false,
              groupLabel: groupLabelText,
              fieldLabel: label,
              dynamicSubgroupHost: true,
              dynamicSubgroupHostLayoutStyle: "moduleLayout",
            },
          },
        },
      };

      attributes[attrName].styleProps = attributes[attrName].styleProps || {};
      attributes[attrName].styleProps.font = {
        selector: selector,
        important: fontDef.important !== false,
      };
    });

    var advancedButtons = moduleDef.advanced && moduleDef.advanced.button ? moduleDef.advanced.button : {};
    Object.keys(advancedButtons || {}).forEach(function (key) {
      var buttonDef = advancedButtons[key] || {};
      var attrName = camelize(key);
      var label = buttonDef.label || groupLabel(key);
      var groupSlug = buttonDef.group_slug || ("design" + upperFirst(attrName));
      var selector = buttonSelector(buttonDef);

      if (!selector) return;

      if (!attributes[attrName]) {
        attributes[attrName] = {
          type: "object",
          selector: selector,
          settings: {},
        };
      } else {
        attributes[attrName].selector = attributes[attrName].selector || selector;
      }

      attributes[attrName].elementType = "button";
      attributes[attrName].settings = attributes[attrName].settings || {};
      attributes[attrName].settings.decoration = attributes[attrName].settings.decoration || {};
      attributes[attrName].settings.decoration.button = {
        groupType: "group-item",
        item: {
          groupSlug: groupSlug,
          priority: buttonDef.priority || 10,
          render: true,
          component: {
            type: "group",
            name: "divi/button",
            props: {
              grouped: false,
              fieldLabel: label,
              attrName: attrName,
              dynamicSubgroupHost: true,
            },
          },
        },
      };
    });

    return attributes;
  }

  function buildMetadata(moduleDef) {
    var slugName = String(moduleDef.slug || "").replace(/_/g, "-");
    var moduleName = moduleDef.block_name || canonicalModuleName(slugName);
    var groups = {};
    var seenGroups = {};

    Object.keys(moduleDef.attrs || {}).forEach(function (key, index) {
      var field = moduleDef.attrs[key] || {};
      var groupSlug = field.toggle_slug || "mainContent";
      if (seenGroups[groupSlug]) return;
      seenGroups[groupSlug] = true;
      groups[groupSlug] = {
        panel: panelName(field.tab_slug),
        priority: (index + 1) * 10,
        groupName: groupSlug,
        component: {
          name: "divi/composite",
          props: {
            groupLabel: field.group_label || groupLabel(groupSlug),
            preset: panelName(field.tab_slug),
          },
        },
      };
    });

    var advancedFonts = moduleDef.advanced && moduleDef.advanced.fonts ? moduleDef.advanced.fonts : {};
    Object.keys(advancedFonts || {}).forEach(function (key, index) {
      var fontDef = advancedFonts[key] || {};
      var attrName = camelize(key);
      var groupSlug = fontDef.group_slug || ("design" + upperFirst(attrName) + "Text");
      if (seenGroups[groupSlug] || !fontSelector(fontDef)) return;

      seenGroups[groupSlug] = true;
      groups[groupSlug] = {
        panel: "design",
        priority: fontDef.group_priority || (300 + ((index + 1) * 10)),
        groupName: groupSlug,
        component: {
          name: "divi/composite",
          props: {
            groupLabel: fontDef.group_label || fontDef.label || groupLabel(key),
            presetGroup: "divi/font",
            dynamicSubgroupHost: true,
            dynamicSubgroupHostLayoutStyle: "moduleLayout",
          },
        },
      };
    });

    var advancedButtons = moduleDef.advanced && moduleDef.advanced.button ? moduleDef.advanced.button : {};
    Object.keys(advancedButtons || {}).forEach(function (key, index) {
      var buttonDef = advancedButtons[key] || {};
      var attrName = camelize(key);
      var groupSlug = buttonDef.group_slug || ("design" + upperFirst(attrName));
      if (seenGroups[groupSlug] || !buttonSelector(buttonDef)) return;

      seenGroups[groupSlug] = true;
      groups[groupSlug] = {
        panel: "design",
        priority: buttonDef.group_priority || (400 + ((index + 1) * 10)),
        groupName: groupSlug,
        component: {
          name: "divi/composite",
          props: {
            clipboardCategory: "style",
            groupLabel: buttonDef.group_label || buttonDef.label || groupLabel(key),
            presetGroup: "divi/button",
            dynamicSubgroupHost: true,
          },
        },
      };
    });

    var metadata = {
      name: moduleName,
      d4Shortcode: moduleDef.slug,
      title: moduleDef.name || moduleDef.slug,
      titles: moduleDef.name || moduleDef.slug,
      description: moduleDef.description || moduleDef.name || moduleDef.slug,
      moduleIcon: moduleDef.icon || "divi/module-code",
      category: moduleDef.type === "child" && !moduleDef.nested_parent ? "child-module" : "module",
      moduleClassName: "et_pb_" + moduleDef.slug,
      moduleOrderClassName: "et_pb_" + moduleDef.slug,
      childrenName: [],
      attributes: buildAttributes(moduleDef),
      customCssFields: {},
      settings: {
        content: "auto",
        design: "auto",
        advanced: "auto",
        groups: groups,
      },
    };

    if (moduleDef.type === "child" && (moduleDef.parent_name || moduleDef.parent_slug)) {
      metadata.parentName = moduleDef.parent_name || canonicalModuleName(moduleDef.parent_slug);
    }

    if (moduleDef.nested_elements) {
      metadata.allowAllElements = !!moduleDef.allow_all_elements;
      metadata.nestable = moduleDef.nestable !== false;
      metadata.settings.groups.contentElements = {
        panel: "content",
        priority: 5,
        groupName: "contentElements",
        multiElements: true,
        component: {
          name: "divi/composite",
          props: {
            groupLabel: translated("elements", "Elements"),
          },
        },
      };
    }

    if (Array.isArray(moduleDef.allowed_child_types) && moduleDef.allowed_child_types.length) {
      metadata.childrenName = moduleDef.allowed_child_types.map(canonicalModuleName).filter(Boolean);
      metadata.childModuleName = metadata.childrenName[0];
      metadata.childModuleTitle = moduleDef.child_item_text || translated("item", "Item");
    }

    return metadata;
  }

  var registered = {};
  var hookAttached = false;

  function registerOne(moduleLibrary, React, moduleDef) {
    if (!moduleDef || !moduleDef.slug) return;

    var moduleName = moduleDef.block_name || canonicalModuleName(moduleDef.slug);
    if (!moduleName || registered[moduleName]) return;

    var Preview = makePreviewComponent(React);

    var definition = {
      renderers: {
        edit: function (props) {
          var nextProps = {};
          Object.keys(props || {}).forEach(function (key) {
            nextProps[key] = props[key];
          });
          nextProps.moduleDef = moduleDef;
          return React.createElement(Preview, nextProps);
        },
      },
      placeholderContent: {
        module: {
          meta: {
            adminLabel: {
              desktop: {
                value: moduleDef.name,
              },
            },
          },
        },
      },
    };

    if (moduleDef.nested_elements && window.divi && window.divi.moduleUtils && window.divi.moduleUtils.elementsCallbacks) {
      definition.callbacks = {
        content: {
          elements: window.divi.moduleUtils.elementsCallbacks,
        },
      };
    }

    moduleLibrary.registerModule(buildMetadata(moduleDef), definition);

    registered[moduleName] = true;
  }

  function registerDefinitions(moduleLibrary, React) {
    window.DiviForgeD5.modules.forEach(function (moduleDef) {
      registerOne(moduleLibrary, React, moduleDef);
    });
  }

  function registerAll() {
    injectPreviewStyles();

    var React = getReact();
    var hooks = getHooks();
    var moduleLibrary = getModuleLibrary();

    if (hooks && !hookAttached) {
      hooks.addAction("divi.moduleLibrary.registerModuleLibraryStore.after", "diviForge.register", function () {
        registerAll();
      });
      hooks.addAction("divi.settings.store.settings-loaded", "diviForge.register", function () {
        registerAll();
      });
      hookAttached = true;
    }

    if (!React || !React.Component || !hooks || !moduleLibrary || typeof moduleLibrary.registerModule !== "function") {
      return false;
    }

    registerDefinitions(moduleLibrary, React);

    return true;
  }

  function waitForDivi(attempt) {
    if (registerAll()) return;
    if (attempt >= 240) {
      window.console && window.console.warn && window.console.warn("Divi Forge: Divi 5 module library was not available.");
      return;
    }
    window.setTimeout(function () {
      waitForDivi(attempt + 1);
    }, 125);
  }

  waitForDivi(0);
})();
