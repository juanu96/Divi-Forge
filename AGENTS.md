# Divi Forge Agent Notes

Read `README.md`, `MODULE-AUTHORING.md`, and `NESTED-MODULES.md` before creating or changing a module.

Important architecture rules:

- Divi Forge targets Divi 5 only.
- Module definitions live in `modules/<name>/module.php`; top-level Divi metadata lives in `module.json`.
- Use `allowed_children` with canonical names for new nested modules.
- Nested views render `$content` inside one stable `data-df-nested-slot` element.
- Inline `children` definitions may recurse; the registry derives parent metadata and depth.
- Native Divi parents own their native descendants. Declare only the direct native child.
- Treat `module.php` as the source of truth and run `wp dforge sync-metadata` after definition changes.
- Preserve saved content with `schema_version`, sequential `migrations`, and optional legacy `aliases` when fields or slugs change.
- Declare script dependencies explicitly; module JavaScript has no implicit jQuery dependency.
- Custom fields are responsive by default. Opt out only with `responsive => false`; use `df_prop_responsive()` when a PHP view must emit breakpoint-specific markup or CSS.
- Run PHP/JavaScript syntax checks and `php scripts/validate.php` (or `wp dforge validate`) after relationship changes.
- Never work around the Divi block tree by moving editor modules between DOM parents.
