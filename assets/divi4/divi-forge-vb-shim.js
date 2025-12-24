(function () {
  // Solo en Visual Builder (Divi 4)
  if (!window.ETBuilderBackend && !window.ET_Builder && !window.ETBuilder) return;

  // Intentamos localizar React
  var React = window.React;
  if (!React || !React.Component) return;

  // Divi 4: registry suele estar en ETBuilderBackend / ET_Builder
  var registry =
    (window.ETBuilderBackend && window.ETBuilderBackend.moduleRegistry) ||
    (window.ET_Builder && window.ET_Builder.ModuleRegistry) ||
    null;

  if (!registry) return;

  // Render básico para módulos df_*
  function makeModulePreview(slug, name) {
    return class DFVBPreview extends React.Component {
      static slug = slug;
      render() {
        // Preview simple (evita fallback “rawContentProcessor”)
        return React.createElement(
          "div",
          { className: "divi-forge-vb-preview" },
          React.createElement("strong", null, name || slug),
          React.createElement(
            "div",
            { style: { opacity: 0.7, marginTop: 6 } },
            "Divi Forge Preview (VB)"
          )
        );
      }
    };
  }

  // Si tu Divi expone lista de módulos registrados, buscamos los df_
  try {
    var all = registry.getAll ? registry.getAll() : null;
    if (!all) return;

    Object.keys(all).forEach(function (slug) {
      if (!slug || slug.indexOf("df_") !== 0) return;

      // ya existe? no lo tocamos
      if (registry.has && registry.has(slug)) {
        // en algunos builds, "has" solo dice que existe el config, no el component
      }

      // Registramos/override un componente VB para este slug
      if (registry.register) {
        registry.register(makeModulePreview(slug, all[slug].name || slug));
      } else if (registry.add) {
        registry.add(makeModulePreview(slug, all[slug].name || slug));
      }
    });
  } catch (e) {
    // silencioso
  }
})();
