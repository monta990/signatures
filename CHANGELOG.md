# Changelog — Email Signatures

All notable changes to this project are documented in this file.
Format based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).
Versioning follows [Semantic Versioning](https://semver.org/).


## [1.8.5] — 2026-12-15

### Fixed

- Restore GLPI 13 configuration-page compatibility by avoiding legacy CSRF token generation on GLPI 12+, while retaining tokens for GLPI 11.
- Apply version-aware token handling to user signature sends, configuration saves, template deletion, font deletion and test emails.
- Keep authentication and permission checks on POST actions; GLPI 12+ uses framework-managed CSRF protection rather than legacy form token fields.

---

## [1.8.4] — 2026-12-08

### Security and compatibility

- Remove the three inline configuration-page event handlers and replace them with delegated listeners in `public/js/signatures-config.js`; remove the global `window.preview` function.
- Declare GLPI Content Security Policy compatibility after scanning production PHP, Twig and JavaScript for inline event handlers, `javascript:` URLs, nonce-less script tags and deprecated GLPI APIs that generate handlers.
- Normalize the WhatsApp country calling code on the server and cap it to the five digits accepted by the configuration field.
- Add an administrator-controlled option to disable outbound GitHub release checks; when disabled, the shared configuration service returns before invoking `UpdateChecker`.
- Cache failed and invalid release-check attempts for six hours as well as successful responses, retaining the last known valid version during GitHub outages and using a negative cache before the first successful check.
- Verify `UserTab` override signatures against upstream GLPI 11 and GLPI 12 `CommonGLPI` implementations and add a PHP compatibility contract test.

### Validation

- Add automated CSP source scanning and regression tests for CSP declarations, event-handler removal, country-code normalization, update-check opt-out and failed-check backoff.

---

## [1.8.3] — 2026-12-06

### Security and maintenance

- Added CodeQL analysis for JavaScript/TypeScript and GitHub Actions, PHPStan level 5 for core configuration/update services, and focused regression/security tests for filename handling, email HTML escaping, font metadata, authorization contracts and CSRF form tokens.
- PHP 8.6 is now a blocking validation target; PHP syntax and extension checks cover PHP 8.2–8.6.
- PHP-CS-Fixer checks the complete runtime PHP tree against a documented legacy baseline of up to 12 fixable files; non-formatting tool failures remain blocking. Gitleaks and zizmor workflow auditing remain enabled.
- Installation ZIPs are generated for pull requests, pushes and manual runs, with 30-day CI artifact retention. Matching semantic-version tags publish the validated ZIP as a permanent GitHub Release asset.
- Corrected uninstall documentation to reflect removal of uploaded templates and custom fonts from the plugin-owned data directory.

### Fixed

- Replaced remaining imagedestroy() calls with unset() for PHP 8.6 compatibility.
- Replaced the deprecated PHP 8.5 response-header variable with `http_get_last_response_headers()` on PHP 8.4+, retaining a `get_defined_vars()` fallback for PHP 8.2–8.3.
- The download-completion cookie now uses Symfony Request's secure-connection detection, preserving correct behavior on local HTTP-only GLPI installations.
- Removed the plugin release number from the update-checker User-Agent and pinned the current GitHub REST API version.

---

## [1.8.2] — 2026-10-07

### Fixed

- Fixed WhatsApp QR generation on GLPI 12, where the legacy `TCPDF2DBarcode` helper file is no longer present in the bundled TCPDF 7 package.
- Replaced the removed TCPDF internal barcode-file include with GLPI's bundled `tecnickcom/tc-lib-barcode` API, which is available on both GLPI 11 and GLPI 12.
- Preserved the existing QR module-size configuration and in-memory PNG workflow.
- Corrected the plugin author metadata key in `setup.php`.

### Compatibility

- Verified QR barcode API availability against GLPI 11 `bugfixes` (`tc-lib-barcode` 2.4.x) and GLPI 12 `bugfixes` / official 12.0.0-rc3 (`tc-lib-barcode` 2.12/2.13.x).

---

## [1.8.1] — 2026-09-07

### Fixed

- Fixed persistence of template label and QR positions by marking all position-editor changes as position changes before saving.
- Position visibility, coordinates, font sizes and QR size are now written only when the Positions editor was modified.

---

## [1.8.0] — 2026-08-21

- Corrected the GLPI update lifecycle to use an idempotent install hook that preserves existing configuration values, including field visibility states.
- Hardened update persistence so GLPI plugin lifecycle operations cannot reset saved field visibility and configuration.
- Fixed persistence of field visibility and positions so saving another configuration tab no longer resets checkbox states.

### Security and hardening

- Restricted the configuration controller and configuration service to users with `config UPDATE` rights.
- Removed the obsolete `csrf_compliant` plugin hook; GLPI 11/12 controller CSRF protection is handled by the core request listener.
- Added PNG dimension limits (maximum 4096×2048 px) before GD decodes uploaded templates.
- Hardened TTF/OTF validation by checking every sfnt table offset and length against the uploaded file size and requiring a valid sfnt magic header for the allowed TTF/OTF extensions.
- Checked the result of custom-font `move_uploaded_file()` and cleaned partial PNG output files on write failure.
- Plugin uninstall now removes only its own persistent data directory under `GLPI_PLUGIN_DOC_DIR/signatures`.
- Fixed the deferred cache-cleanup logger check to use `method_exists()` for the static `Toolbox::logInFile()` method.

### Compatibility and maintenance

- Updated the installation prerequisite message to PHP 8.2, matching the declared minimum PHP version.
- Completed the translation catalog with the PNG processing and generated-file error messages.
- Updated plugin metadata to explicitly describe GLPI 11 and GLPI 12 compatibility.
- Removed a duplicate `Signature::checkRequirements()` call from the email-send controller.
- Fixed QR generation under namespaced PHP classes by resolving TCPDF2DBarcode from the global namespace.
- Fixed persistence of field enabled/disabled states by submitting an explicit 0/1 value for every position field.
- Removed remaining English JavaScript UI fallbacks so confirmation, PNG validation, and preview errors use the plugin translation catalog.
- Localized the delete confirmation dialog and removed its English fallback.
- Completed the PSR-4 namespace audit for PHP built-in classes and fixed the `finfo` MIME detection reference.
- Improved the General settings layout with a responsive two-column grid for social networks and WhatsApp configuration.
- Aligned the user-tab configuration indicator with GLPI's standard badge styling and kept the GitHub releases link alongside the version information.
- Completed namespace audit for PSR-4 classes and imported remaining global GLPI classes explicitly.
- Fixed the GLPI `Session` class import in the namespaced configuration service.
- Fixed namespace resolution for the GLPI `TemplateRenderer` service.
- Fixed namespace resolution for plugin and GLPI configuration classes in the configuration service.
- Replaced direct cache-directory deletion with GLPI's native cache manager and deferred cleanup until request shutdown.
- Clears GLPI's regenerable cache on installation/update so stale compiled Twig templates from previous plugin versions are not reused.
- Modernized the plugin architecture for GLPI 11 and GLPI 12 using PSR-4 classes under `src/`.
- Replaced plugin `front/` HTTP endpoints with Symfony controllers under `src/Controller/`.
- Centralized plugin URLs and filesystem paths in the namespaced `Paths` service.
- Added the GitHub release update checker as a namespaced service with six-hour caching and safe fallback.
- Preserved the existing signature generation, configuration, preview, download, QR and email workflows.

---

## [1.7.6] — 2026-07-27

- Completed missing Spanish (Mexico) and French translations used by the plugin.
- Removed `.code-review-graph` development artifacts from the distribution package.
- Reduced personal information written to mail logs; signature mail events now use the user ID instead of recipient/name/subject details.

- Added the missing localized **Close** label in the signature preview modal.

- Integrated the GitHub version status into the General tab using a compact, non-intrusive layout.

- Added missing Spanish (Mexico) and French translations for the GitHub version checker.
- Added a **Download signature** action inside the user signature preview modal, synchronized with the WhatsApp QR option.

### Security

- Harden custom font uploads with maximum size, allowed extension, MIME validation and minimal sfnt header/directory validation.
- Uploaded PNG templates are decoded and re-encoded with GD before being persisted.

### Fixed

- QR images are decoded directly from memory, eliminating the predictable per-user temporary QR filename and its concurrent-request race condition.
- Plugin web URLs are centralized in `PluginSignaturesPaths` and resolve correctly from either `/plugins` or `/marketplace`.

### Added

- GitHub stable-release checker for `monta990/signatures`, cached for 6 hours with stale-cache fallback.

### Compatibility

- Audited plugin API usage against the current GLPI `11.0/bugfixes` branch.
- Replaced deprecated PHPMailer-compatible `GLPIMailer` calls/properties with the native Symfony Mime `Email` API exposed by GLPI 11.
- Replaced `Toolbox::logError()` exception-path calls with `Toolbox::logInFile()`.
- Confirmed `Dropdown::getDropdownName()` is not using its deprecated `$withcomment` parameter.
- Kept the current GLPI tab integration and plugin registration APIs because they remain in active use by GLPI 11 core.

---

## [1.7.5] — 2026-05-23

### Fixed

- QR temp file is now always deleted even when `imagecreatefrompng()` returns `false`, preventing temp file leaks.
- `imagecreatefrompng()` return value is now checked before use; avoids `TypeError` on corrupted QR data.
- `imagepng()` failure now throws a `RuntimeException` instead of silently returning a missing file path.
- Built-in font path in `resolveUserFont()` corrected from `/fonts/` to `/public/fonts/`.
- Open redirect in test-email flow: back URL no longer uses `HTTP_REFERER`; now always redirects to the config page.

---

## [1.7.4] — 2026-05-22

### Fixed

- All form fields in the config form now have `id` attributes; all `<label>` elements have matching `for` attributes. Resolves 25 "no id or name" and 16 "label not associated" browser accessibility warnings with no functional changes.

---

## [1.7.3] — 2026-05-13

### Added

- **Configurable QR module size** — new `QR module size` field (1–10 px/module, default 3) in General settings. Controls the physical size of the WhatsApp QR code in the generated signature. The QR is rendered at native resolution (no resampling), so each value produces a crisp, pixel-perfect result. The position editor placeholder updates to match on save.

---

## [1.7.2] — 2026-05-08

### Changed

- Replace deprecated `finfo_open()` / `finfo_close()` with OOP `new finfo()` for better GLPI 11/12 and PHP compatibility.

---

## [1.7.1] — 2026-05-02

### Changed

- Changed imagedestroy() to unset() for future PHP 8.6+ proof.

## [1.7.0] — 2026-04-26

### Added

- **GLPI mail log integration** — successful deliveries now write tagged entries to `files/_log/mail.log`, through `Toolbox::logInFile()`.

### Changed

- **Twig templates.** HTML output migrated from inline PHP `echo` strings to Twig templates. All business logic, POST handlers, and redirects remain in PHP — only the HTML layer moved to Twig.
- **`inc/renderer.class.php`** (`PluginPhonebgRenderer`): helper class that resolves template paths relative to `GLPI_ROOT` (handles both `plugins/` and `marketplace/` installation locations) and wraps `TemplateRenderer::getInstance()`.
- **GLPI 11.0+ compatibility.** Plugin now works with GLPI 11.x, and is ready for 12+. `TemplateRenderer` (used internally by this plugin since this version).
- Minimum GLPI version is from `11.0``.
- Minimum PHP version is from `8.2` (actual minimum imposed by `mixed` return type and `GdImage` type hint).

### Upgrade notes

- **Safe to upgrade from any previous version.** No database changes. No data migration needed. All existing configuration, uploaded templates, and uploaded fonts are preserved.

---

## [1.6.2] — 2026-04-18

### Added

- **TikTok field**: new configurable text field in the **General** settings tab.
  Value is rendered on the PNG signature as plain text, positioned independently
  per template via the drag-and-drop editor.
  - Default position: Y=227 px, X=63 in GD pixel space (new row below the social row).
  - Has its own **enabled/disabled toggle** in the position editor table, independent per template.
  - Only rendered if the configured value is non-empty.
  - Config key: `tiktok_page` stored in `glpi_configs` under `plugin_signatures`.
  - Position/size/enabled keys added to `plugin_signatures_getDefaults()` — existing
    installations receive them automatically on next update via `plugin_signatures_update()`.
  - UI uses Tabler icon: `ti-brand-tiktok`.

---

## [1.6.1] — 2026-04-17

### Added

- **Social media fields — X (Twitter), LinkedIn, Instagram, Snapchat**: four new
  configurable text fields available in the plugin's **General** settings tab.
  Each value is rendered on the PNG signature as plain text, positioned independently
  per template (With mobile / Without mobile) via the drag-and-drop editor.
  - Default positions: row at Y=205 px — X at (63,205), LinkedIn at (185,205),
    Instagram at (320,205), Snapchat at (450,205) in GD pixel space.
  - Each field has its own **enabled/disabled toggle** in the position editor table,
    independent per template. Hidden fields are skipped entirely during PNG generation.
  - Fields are only rendered if the configured value is non-empty (same behavior as
    the existing Facebook field).
  - Config keys: `x_page`, `linkedin_page`, `instagram_page`, `snapchat_page` stored
    in `glpi_configs` under `plugin_signatures`.
  - All position/size/enabled keys added to `plugin_signatures_getDefaults()` — existing
    installations receive them automatically on next update via `plugin_signatures_update()`.
  - UI uses Tabler icons: `ti-brand-x`, `ti-brand-linkedin`, `ti-brand-instagram`,
    `ti-brand-snapchat`.

---

## [1.6.0] — 2026-04-12

### Added

- **Per-field visibility toggle**: each field in the position editor table now has a
  checkbox (**Show / hide**) that controls whether that field is rendered in the
  generated PNG. When unchecked, the overlay is hidden in the drag-and-drop editor
  and the field is skipped entirely during PNG generation — no empty space is left.
  - Applies independently to both templates (With mobile / Without mobile).
  - State stored in `glpi_configs` as `sig_{base}_{field}_enabled` (1 = visible,
    0 = hidden). Defaults to 1 for all fields.
  - `plugin_signatures_getDefaults()` updated with the new keys; existing
    installations receive them automatically on the next update via
    `plugin_signatures_update()`.

---

## [1.5.1] — 2026-04-09

### Fixed

- **Incorrect CSS in labels**: fixed in correct type of CSS in user text for user.class.

---

## [1.5.0] — 2026-03-22

### Added

- **Custom font upload**: administrators can now upload TTF and OTF font files (max. 2 MB)
  from the new **Fonts** tab in the plugin configuration page. Uploaded fonts are stored in
  `GLPI_PLUGIN_DOC_DIR/signatures/fonts/` and survive plugin updates.
- **Per-role font selection**: two dropdowns (**Bold font** and **Regular font**) let
  administrators choose which font to use for the name field and all other fields
  respectively. Selecting "Built-in (Avenir)" always falls back to the bundled Avenir fonts.
- **Font validation via magic bytes**: uploaded files are validated against known TTF/OTF
  magic byte signatures (`00 01 00 00`, `true`, `OTTO`) before being saved, preventing
  disguised non-font files regardless of extension or MIME type reported by the browser.
- **Font serving endpoint** (`resource.send.php?resource=font&name=`): serves user-uploaded
  fonts to the browser for live `@font-face` preview in the position editor.
- **Installed fonts table**: lists all uploaded fonts with their active role badge (Bold /
  Regular) and a per-font delete button with its own CSRF token.
- **`PluginSignaturesPaths::resolvedFontBold/Regular()`**: resolve the active font path
  at generation time — user font if configured and readable, built-in Avenir otherwise.
- **`PluginSignaturesSignature::validateFontFile()`**: magic-byte validation for uploaded fonts.
- **`PluginSignaturesSignature::sanitizeFontFilename()`**: sanitizes uploaded font filenames
  to ASCII-safe names before writing to disk.
- 24 new translatable strings added to all locales (es_MX, en_US, en_GB, fr_FR).

---

## [1.4.0] — 2026-03-22

### Changed

- **Base language changed from Spanish to English**: the plugin's `msgid` strings are now
  English. Previously all `__()` calls used Spanish as the source string, meaning a GLPI
  instance without any of the bundled locales would display Spanish. Now the fallback
  language is English, consistent with GLPI plugin conventions.
  - All PHP files updated: `__('Cadena en español', 'signatures')` →
    `__('English string', 'signatures')`.
  - `signatures.pot` rebuilt with English msgids (118 strings; 6 orphaned entries removed).
  - `es_MX.po` — msgids updated to English; Spanish `msgstr` values preserved.
  - `en_US.po` — msgids updated to English; `msgstr` entries left empty (base language).
  - `en_GB.po` / `fr_FR.po` — msgids updated to English; existing translations preserved.
- **License upgraded from GPL v2+ to GPL v3+**: aligns with GLPI's own license.
  `LICENSE` file replaced with the official GPL v3 text. Updated in `setup.php`,
  `plugin.xml`, and `README.md`.

---

## [1.3.4] — 2026-03-22

### Fixed

- **`inc/paths.class.php` — missing `GLPI_ROOT` guard**: added the standard
  `if (!defined('GLPI_ROOT')) die(...)` guard. It was the only file in `inc/` without
  it, leaving the class directly accessible via HTTP.
- **`inc/paths.class.php` — inconsistent indentation**: `pluginDir()` and the font/URL
  methods used 4-space indent while the rest of the file used 3-space (GLPI style).
  All methods now use 3-space indent uniformly.
- **`inc/paths.class.php` — typo in docblock**: `"si esta en plugins"` corrected to
  `"si está en plugins"` (missing accent).
- **`front/resource.send.php` — hardcoded untranslatable strings**: `exit('Recurso
  inválido')` and `exit('No encontrado')` replaced with `exit(__(..., 'signatures'))`.
  Both strings added to POT and all locale files (es_MX, en_US, en_GB, fr_FR).
- **`front/download.php` — unreliable `HTTP_REFERER` fallback**: error redirects now
  use a computed URL (`User::getFormURLWithID()` + `forcetab`) instead of the
  `HTTP_REFERER` header, which can be absent when browsers enforce referrer policies.
- **`front/send.php` — unreliable `HTTP_REFERER` fallback**: same fix applied in normal
  send mode. Test mode keeps `HTTP_REFERER` as fallback since it always originates from
  the config page (no userid available there).
- **Log prefix inconsistency**: `download.php` used an em-dash (`–`) in
  `'signatures plugin – generatePNG'` while `send.php` used a hyphen (`-`). Both now
  use a hyphen consistently.
- **`inc/signature.class.php` — direct call to global function**: `generatePNG()` called
  `plugin_signatures_getDefaults()` (global function from `setup.php`) directly, bypassing
  `PluginSignaturesConfig`. Replaced with `PluginSignaturesConfig::getDefaults()`, which
  delegates to `setup.php` as the single source of truth. Added `getDefaults()` static
  method to `inc/config.class.php`.
- **`inc/user.class.php` — non-standard tab key**: `getTabNameForItem()` returned an
  associative key `['signatures' => ...]`. GLPI expects integer keys; changed to
  `[1 => ...]`.

### Changed

- **Upload validation simplified**: removed the non-blocking dimension warning that
  fired when a template's width or height fell outside the 400–2000 × 100–800 px
  range. The only hard server-side limit is now **file size (300 KB)**. MIME type
  validation (PNG only) is still enforced and remains a blocking check.
- **Recommended template dimensions updated to 650×250 px**: all UI hints, README,
  and documentation previously referenced ~650×216 px. The new recommended size is
  **650×250 px**, displayed as a non-blocking helper text below each template upload
  input ("Solo PNG · Máx. 300 KB · Dimensiones recomendadas: 650×250 px").

---

## [1.3.3] — 2026-03-14

### Changed

- **Upload validation simplified**: removed the non-blocking dimension warning that
  fired when a template's width or height fell outside the 400–2000 × 100–800 px
  range. The only hard server-side limit is now **file size (300 KB)**. MIME type
  validation (PNG only) is still enforced and remains a blocking check.
- **Recommended template dimensions updated to 650×250 px**: all UI hints, README,
  and documentation previously referenced ~650×216 px. The new recommended size is
  **650×250 px**, displayed as a non-blocking helper text below each template upload
  input ("Solo PNG · Máx. 300 KB · Dimensiones recomendadas: 650×250 px").

---

## [1.3.2] — 2026-03-13

### Added

- **Inline text formatting in email fields**: the email body and footer now support
  a lightweight markdown-style syntax rendered as inline CSS styles (Outlook/Gmail
  compatible):
  - `**texto**` → **bold** (`font-weight:bold`)
  - `*texto*` → *italic* (`font-style:italic`)
  - `__texto__` → underline (`text-decoration:underline`)
  Formats can be combined (e.g. `**__bold underline__**`).
- **Format toolbar (B / I / U)**: a three-button toolbar appears above the Body and
  Footer textareas. Clicking a button wraps the selected text in the corresponding
  markers, or inserts a placeholder word if nothing is selected.
- **Editable X/Y position inputs**: the Posición column in the position editor table
  now renders two independent numeric inputs (X and Y) per field instead of a
  read-only text label. Typing a value moves the corresponding canvas element
  immediately, keeping drag and manual entry always in sync.
- **Placeholder labels on X/Y inputs**: each position input carries
  `placeholder="X"` or `placeholder="Y"` so their purpose is clear at a glance.
- **Active-tab persistence after save**: the form tracks the currently visible tab
  via a hidden `active_tab` input. After saving, the page redirects back to the same
  tab using a URL hash (`#tab-positions`, `#tab-cel`, etc.) and Bootstrap Tab API
  activates it on load.
- **`.gitignore`**: ignores OS artifacts (`.DS_Store`, `Thumbs.db`), editor
  directories, zip files, and the `templates/` directory.

### Fixed

- **Drag boundary clamping**: fields can no longer be dragged outside the template
  image. `onMove()` now computes the maximum allowed CSS position as
  `img.clientWidth - el.offsetWidth` (and the Y equivalent), so the limit accounts
  for the element's own size and adapts to any template resolution or viewport width.
  Previously only the minimum (0) was enforced.
- **Manual input boundary clamping**: the same boundary logic is applied when the
  user types into the X or Y inputs. Maximum GD coordinates are pre-calculated by
  `applyScale()` and stored in `el.dataset` so they remain available even when the
  canvas tab is hidden (`clientWidth = 0`).
- **JS broken by `<?= ?>` inside heredoc**: `SIG_I18N` and `SIG_USER_I18N` objects
  were rendered as literal PHP tags inside `echo <<<HTML` blocks, corrupting the
  entire script. All translated strings are now pre-computed as PHP variables before
  the heredoc and interpolated via `{$_var}` syntax.
- **Race condition in `generatePNG()`**: the temporary PNG file is now named with
  `uniqid('', true)` in addition to the user ID, ensuring concurrent requests each
  get their own file.
- **Server-side position sanitization**: coordinate values received via POST are now
  clamped to `0–9999` (X/Y) and `1–200` (font size) before being stored in DB.
- **Reset confirmation dialog**: clicking "Restaurar posiciones por defecto" now
  shows a `confirm()` prompt before applying the reset. The prompt text is fully
  translatable via the i18n system.
- **`resource.send.php` HTTP caching**: emits `Last-Modified` and `ETag` headers
  and returns `304 Not Modified` when the client already has the current version.
- **`signature.class.php` fallback coordinates**: the `$p()` lambda now reads
  missing config values from `plugin_signatures_getDefaults()` instead of
  hardcoded literals, keeping a single source of truth.
- **Dark-mode text visibility**: replaced hardcoded `text-muted` classes with
  `text-body-secondary` and added CSS overrides using Bootstrap 5.3 CSS variables
  (`--bs-body-color`, `--bs-secondary-color`) so all helper text adapts correctly
  to both light and dark GLPI themes.
- **Hardcoded UI strings fully extracted to i18n**: all remaining visible strings
  (placeholders, help text, demo data, JS alerts and confirms) are now routed
  through `__()` and included in all locale files (es_MX, en_US, en_GB, fr_FR).

---

## [1.3.1] — 2026-03-13

### Added

- **Touch support in the position editor**: drag-and-drop field handles now respond
  to `touchstart` / `touchmove` / `touchend` events, enabling the editor on tablets
  and touch-screen desktops.
- **QR row in the position table**: the QR code field now appears in the font-size
  table inside the position editor, showing its current X,Y coordinates.
- **Dynamic scale in the position editor** (`applyScale()`): field overlays are
  repositioned in CSS space on every tab-open and window resize event using the ratio
  `img.clientWidth / img.naturalWidth`, so they remain accurately aligned regardless
  of screen width.
- **Spinner on the Save button**: the Save button is disabled and its icon replaced
  with a `spinner-border` on form submit to prevent double-clicks.
- **PNG dimension warning on upload**: if the uploaded template is outside the
  recommended ~650x216 px range, a non-blocking WARNING flash message is shown.
- **`buildMailPayload()` static method** in `PluginSignaturesSignature`: centralizes
  email address resolution, variable substitution, subject/body/footer assembly, and
  filename sanitization. Accepts an `$isTest` flag that prepends `[PRUEBA]` to the
  subject.
- **Incomplete-configuration badge** on the user profile tab: an orange `!` badge
  appears on the tab label when the relevant template or outgoing email is not
  configured.
- **Tab labels and position-editor titles are now translatable**: `General`,
  `Con celular`, `Sin celular`, `Posiciones`, and both editor section headers are
  passed through `__()` and included in all locale files.
- **`filemtime()` cache-buster**: template image URLs append `&t={filemtime}` instead
  of `&t={time()}`, so the browser reloads the image only when the file changes.
- **Independent delete forms**: Delete-template buttons now have individual CSRF
  tokens and are fully decoupled from the main configuration form.
- **`imagecopyresampled()` for QR placement**: replaces `imagecopy()` and uses the
  actual pixel dimensions of the QR image, fixing silent cropping for QRs larger
  than 100 px.
- **Bidirectional font-size auto-adjust for the user name**: the rendering loop now
  both decreases and increases font size (bounded by the configured maximum) so short
  names use the full allocated size.
- **XSS fix in `buildEmailHtml()`**: bold-markdown replacement rewritten with
  `preg_replace_callback()` and `htmlspecialchars()` on the captured group.
- **`ob_end_clean()` on all error paths in `download.php`**: prevents partial binary
  output from being flushed before a redirect header.
- **Signature preview modal**: Preview button on the user profile tab opens the
  rendered PNG in a modal before downloading or sending.
- **Clickable variable badges**: `{nombre}`, `{empresa}`, `{fecha}` insert the
  variable at the cursor position in the last focused email field.
- **Unsaved-positions indicator**: the Positions tab shows an orange dot and a warning
  banner when field positions have been modified but not yet saved.
- **`plugin_signatures_update()`** in `setup.php`: ensures upgrades from older
  versions receive new configuration keys without a full reinstall.
- **`PluginSignaturesConfig` class** (`inc/config.class.php`): centralizes access to
  `glpi_configs`; `invalidate()` is called after saving to guarantee fresh reads.
- **Friendly sender name**: outgoing emails now use `$CFG_GLPI['from_email_name']`
  (fallback `admin_email_name`) as the display name in the From header via
  `\Symfony\Component\Mime\Address`.

### Fixed

- `Content-Disposition` header in `download.php` now includes `filename*=UTF-8''`
  (RFC 6266) for correct handling of non-ASCII file names.
- `catch (Throwable)` blocks in `send.php` and `download.php` now call
  `Toolbox::logError()` so errors appear in the GLPI log.

### Removed

- **`fonts/AvenirBook.ttf`**: never referenced in any code path; removed to reduce
  package size.
- **`front/send_test.php`**: merged into `send.php`. Test-email mode is now triggered
  by posting `is_test=1`.

### Changed

- Button classes updated to native Bootstrap/Tabler tokens for full theme
  compatibility (light and dark): Descargar firma and Enviar por correo use
  `btn-primary`, Vista previa / Enviar correo de prueba / Reset posiciones use
  `btn-outline-secondary`, Guardar uses `btn-warning`, Eliminar plantilla uses
  `btn-danger`.
- All `Config::getConfigurationValues()` calls go through `PluginSignaturesConfig`.
- Locale count updated from 86 to 91 `msgid` entries across `es_MX`, `en_US`,
  `en_GB`, `fr_FR` and the `.pot` template.
- `plugin.xml` updated with the `1.3.1` release entry.

---

## [1.3.0] — 2026-03-08

### Added

- **Signature preview**: new "Preview" button on the user profile tab opens the
  final rendered PNG in a modal before downloading or sending. Uses
  `download.php?preview=1` for inline display.
- **Clickable variable badges**: `{nombre}`, `{empresa}`, `{fecha}` in the email
  configuration panel are now clickable — click inserts the variable at the cursor
  position in the last focused field (subject, body, or footer).
- **Unsaved positions indicator**: the Positions tab shows an orange dot and a warning
  banner when field positions have been modified but not yet saved.
- **`plugin_signatures_update()`** in `setup.php`: ensures installations upgrading
  from older versions receive new configuration keys (position defaults) without
  needing a full reinstall.
- **`PluginSignaturesConfig` class** (`inc/config.class.php`): centralizes all access
  to `glpi_configs` for the plugin. Caches the config array for the duration of the
  HTTP request; `invalidate()` is called after saving to guarantee fresh reads.
- Sending feedback on "Download" and "Send" buttons: spinner replaces the icon and
  the button is disabled on click to prevent double submission.

### Fixed

- `Content-Disposition` header in `download.php` now includes `filename*=UTF-8''...`
  (RFC 6266) for correct handling of non-ASCII file names on all clients.
- `catch (Throwable)` blocks in `send.php`, `send_test.php`, and `download.php` now
  call `Toolbox::logError()` so errors are traceable in the GLPI log instead of being
  silently discarded.

### Changed

- All `Config::getConfigurationValues('plugin_signatures')` calls across the plugin
  now go through `PluginSignaturesConfig::getAll()` / `::get()`.
- `plugin.xml` descriptions updated to reflect v1.3 features in all four languages.

---

## [1.2.0] — 2025-03-08

### Added

- **Visual position editor** (Positions tab in plugin config): drag-and-drop each
  signature field over the actual PNG template at 1:1 pixel scale, using the real
  Avenir TTF fonts rendered via `@font-face`. Positions and font sizes are stored in
  `glpi_configs` — no PHP editing required.
- **`plugin_signatures_getDefaults()`** in `setup.php`: single source of truth for all
  default coordinate and font-size values for both templates (with/without mobile).
- `plugin_signatures_install()` initializes position keys on first install only
  (uses `array_diff_key` to never overwrite existing config).
- `plugin_signatures_uninstall()` now deletes all keys returned by `getDefaults()`
  (previously only deleted the five general keys).
- **Restore defaults** button per template in the position editor.
- Per-field font size inputs in the position editor table with live position display.
- `PluginSignaturesSignature::sanitizeFilename()` static method: eliminates the
  three-way duplication of filename sanitization logic across `download.php`, `send.php`,
  and `send_test.php`.
- `PluginSignaturesSignature::buildEmailHtml()` static method: eliminates the
  duplication of dynamic variable replacement, bold markdown processing, and HTML
  envelope construction between `send.php` and `send_test.php`. Accepts an `$isTest`
  flag for the test-email warning banner.

### Fixed

- **`hasBase` logic** in `user.class.php`: previously required *both* templates to
  enable the download/send buttons for any user. Now checks only the template
  relevant to the user (`base1` if they have a mobile number, `base2` otherwise).
- **`RuntimeException` from `generatePNG()`** was unhandled in `download.php` and
  `send.php`, causing a blank screen on invalid entity. Both endpoints now wrap the
  call in `try/catch` and show a GLPI error message.
- **`include_qr` logic in `send_test.php`**: was incorrectly derived from the
  WhatsApp country code config key. Now correctly based on whether the current admin
  user has a mobile number, matching the behavior of `download.php`.
- **CRLF line endings** in `download.php`, `resource.send.php`, and
  `paths.class.php` — normalized to LF.
- `plugin_signatures_check_prerequisites()` now validates PHP >= 8.1 and the GD
  extension, providing actionable error messages before installation instead of
  failing at runtime.
- Minor: inconsistent indentation of `'version'` key in `plugin_version_signatures()`.

### Changed

- `plugin_signatures_uninstall()` derives the key list from `getDefaults()` instead
  of a hardcoded array.
- `plugin.xml` updated to include the `1.2.0` release entry.
- `.gitattributes` added to enforce LF line endings across all text files.
- `signature.class.php` reads all field coordinates from `glpi_configs` (via
  `PluginSignaturesConfig::getAll()`) with per-key fallback to hardcoded defaults.

---

## [1.1.0] — 2025-03-07

### Added

- **Email delivery**: new "Send by email" button on the user profile tab sends the
  generated PNG as an attachment via GLPI's outgoing mail system (`GLPIMailer`).
- **Email configuration** (new section in the General tab):
  - Subject, body, and footer fields with dynamic variable support:
    `{nombre}` (user full name), `{empresa}` (entity name), `{fecha}` (current date).
  - `**bold**` markdown support in body and footer rendered as
    `<span style="font-weight:bold">` for broad email client compatibility.
  - `{empresa}` resolved from the user's entity, with fallback to `$CFG_GLPI['name']`
    for the root entity (id = 0).
- **Test email button**: sends a preview email to the current admin's registered
  address. Includes a yellow warning banner in the email body to distinguish it from
  production sends. Endpoint: `front/send_test.php` (POST only, CSRF validated
  automatically by GLPI's `CheckCsrfListener`).
- New `front/send.php` and `front/send_test.php` endpoints.
- `PluginSignaturesSignature::checkEmailConfig()` static method for validating that
  subject and body are configured before allowing email sends.
- Internationalization expanded to `en_GB` locale (previously only `es_MX`, `en_US`,
  `fr_FR`). All `.po`/`.mo` files regenerated.

### Fixed

- Logo PNGs (`logo.png`, `logo_small.png`) regenerated with proper RGBA transparent
  background matching GLPI's official plugin style (white card + gold flap on
  transparent backing).
- `banner.png` regenerated using Avenir fonts from the plugin's own `fonts/` directory
  for visual consistency.

### Changed

- Plugin folder renamed from `signatures_v2` to `signatures`.
- `PluginSignaturesSignature::buildEmailHtml()` uses inline `<span>` style for bold
  instead of `<strong>` for compatibility with Outlook and legacy mail clients.

---

## [1.0.0] — 2025-02-26

### Added

- Initial release.
- Generates personalized PNG email signatures per GLPI user from a configured
  background template, overlaying text with PHP GD and Avenir TTF fonts.
- Two configurable PNG templates: `base.png` (with mobile) and `base2.png` (without
  mobile). Template selection is automatic based on the user's `mobile` field.
- Fields rendered on the signature:
  - Full name (`getFriendlyName()`) with automatic font size reduction (40px -> 20px)
    to prevent overflow.
  - Title / position (`glpi_usertitles` via `usertitles_id`).
  - Primary email address (`glpi_useremails`, `is_default = 1`).
  - Mobile number, entity phone, extension or office phone (dynamic layout).
  - Facebook page name and corporate website (from the user's entity).
- Optional WhatsApp QR code generated with TCPDF (bundled with GLPI), placed at a
  fixed position on the template.
- Configuration page (plugin config tab):
  - Facebook page name field.
  - WhatsApp country code (numeric, no `+`).
  - Template upload/preview/delete for both templates (PNG, max 300 KB, MIME
    validation).
- Dedicated "Email Signature" tab on each GLPI user profile (via `CommonGLPI` tab
  registration).
- Access control: users can download their own signature; `config UPDATE` right
  required to download another user's signature.
- `front/download.php`: generates PNG, streams it as a download, and deletes the
  temporary file.
- `front/resource.send.php`: serves template PNGs to the browser (requires
  `config READ` right).
- `inc/paths.class.php`: centralizes all physical paths and URLs.
- `inc/signature.class.php`: generation logic with `generatePNG()` and
  `checkRequirements()`.
- `inc/user.class.php`: GLPI tab registration and UI.
- Internationalization: `es_MX`, `en_US`, `fr_FR` locales with compiled `.mo` files.
- `plugin.xml` for GLPI marketplace submission.
- GLPI 11.0+ compatibility (`Plugin::registerClass`, `Session::checkLoginUser`,
  Bootstrap 5 card/ribbon UI patterns).
