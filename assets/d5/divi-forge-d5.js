(function () {
  if (!window.DiviForgeD5 || !Array.isArray(DiviForgeD5.modules)) return;

  function onReady(fn) {
    document.addEventListener("et_builder_api_ready", function () {
      try {
        fn(window.API || (window.ET_Builder && window.ET_Builder.API));
      } catch (e) {}
    });
  }

  function pickAttrs(schema, props) {
    var out = {};
    props = props || {};
    schema = schema || {};
    Object.keys(schema).forEach(function (k) {
      // Divi suele pasar props directamente con el nombre del campo
      // Si no viene, usamos default del schema
      out[k] = props[k] !== undefined ? props[k] : schema[k].default;
    });
    return out;
  }

  async function renderViaAjax(slug, attrs) {
    var fd = new FormData();
    fd.append("action", "divi_forge_render");
    fd.append("slug", slug);

    // Mandamos JSON (y también planos por compatibilidad)
    fd.append("attrs", JSON.stringify(attrs || {}));
    Object.keys(attrs || {}).forEach(function (k) {
      fd.append("attrs[" + k + "]", attrs[k]);
    });

    var res = await fetch(DiviForgeD5.ajaxUrl, {
      method: "POST",
      body: fd,
      credentials: "same-origin",
    });

    var json = await res.json();
    if (!json || !json.success) return "<div>Divi Forge: render error</div>";
    return json.data && json.data.html ? json.data.html : "";
  }

  function registerModules(API) {
    if (!API || !API.Modules || typeof API.Modules.register !== "function") return;

    var React = window.React;
    if (!React || !React.Component) {
      // Si React no está, mejor no registramos nada para evitar texto raro
      return;
    }

    var modulesToRegister = [];

    DiviForgeD5.modules.forEach(function (m) {
      // Creamos una clase React por módulo (ETBuilderModule style)
      class DiviForgeModule extends React.Component {
        static slug = m.slug;

        constructor(props) {
          super(props);
          this.state = { html: "<div>Loading…</div>" };
          this._alive = true;
        }

        componentDidMount() {
          this.updatePreview();
        }

        componentDidUpdate(prevProps) {
          // Si cambian props, refrescamos preview
          // (comparación simple; suficiente para MVP)
          if (prevProps !== this.props) {
            this.updatePreview();
          }
        }

        componentWillUnmount() {
          this._alive = false;
        }

        async updatePreview() {
          var attrs = pickAttrs(m.attrs, this.props);
          var html = await renderViaAjax(m.slug, attrs);
          if (this._alive) this.setState({ html: html });
        }

        render() {
          return React.createElement("div", {
            className: "divi-forge-d5-preview",
            dangerouslySetInnerHTML: { __html: this.state.html },
          });
        }
      }

      modulesToRegister.push(DiviForgeModule);
    });

    // ✅ IMPORTANT: el API espera un ARRAY de módulos (componentes React)
    API.Modules.register(modulesToRegister);
  }

  onReady(registerModules);
})();
