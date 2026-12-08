# HANDOFF — Email Signatures 1.8.4

## Delivery

- Plugin: Email Signatures (`signatures`)
- Version: 1.8.4
- Base: GLPI 11.x and GLPI 12.x
- Minimum PHP: 8.2
- License: GPL-3.0+

## Changes

- Remove the three inline configuration-page event handlers and bind template previews and numeric input normalization through delegated listeners in `public/js/signatures-config.js`.
- Remove the global `window.preview` function.
- Declare `csp_compliant => true` after scanning production PHP, Twig and JavaScript for inline event attributes, `javascript:` URLs, script tags without a nonce, and deprecated GLPI APIs that generate handlers.
- Normalize the WhatsApp country calling code on the server, reject non-scalar values and limit persisted data to five digits.
- Add a General-settings checkbox that disables the outbound GitHub release lookup; when disabled, the shared configuration service returns before invoking `UpdateChecker`.
- Cache successful, failed and invalid release-check attempts for six hours. A failed refresh preserves the last known valid version; a first-run failure writes a negative cache entry to prevent repeated timeouts.
- Verify `UserTab` override signatures against upstream `CommonGLPI` in GLPI 11 and GLPI 12 and add a compatibility contract test. The upstream extension signatures are identical across both branches, so no speculative runtime adaptation was introduced.
- Add automated CSP and outbound-connection regression tests.
- Bump plugin version and marketplace metadata to 1.8.4.

## Architecture and runtime

The GLPI plugin structure remains unchanged. Production files stay inside `signatures/`; CI scripts and contract tests remain development-only and are excluded from the installation ZIP. No database schema migration or new runtime dependency is introduced. The new `check_for_updates` key is added idempotently through the existing defaults/install lifecycle, so an existing installation receives the default-enabled setting without overwriting existing administrator choices.

## CSP compatibility

- Config-page interactions are attached by JavaScript loaded through GLPI's `add_javascript` hook.
- Twig templates contain no inline JavaScript event-handler attributes or script blocks.
- Production sources contain no `javascript:` URLs or deprecated GLPI APIs that synthesize inline event handlers.
- `plugin_version_signatures()` declares strict `csp_compliant => true`.
- The automated scanner runs against `setup.php`, `templates/`, `src/` and `public/js/`.

## Validation

GitHub Actions provides:
- PHP lint and required extension checks across PHP 8.2–8.6.
- Existing regression tests plus CSP, country-code normalization, update opt-out, failed-check backoff and GLPI tab compatibility contracts.
- PSR-4, JavaScript syntax and gettext catalog checks.
- CodeQL for JavaScript/TypeScript and Actions; Gitleaks; zizmor; PHPStan level 5.
- Installation ZIP root and production-file validation.

The `UserTab` compatibility test uses the exact public method signatures found in the upstream GLPI 11.0 and 12.0 `CommonGLPI` branches. Full runtime integration against separate GLPI/database installations remains a deployment-level test requirement.

## Deployment

1. Download `signatures-1.8.4.zip` from the GitHub Release.
2. Install or update it through Setup → Plugins → Upload a plugin, or extract it into the GLPI plugin directory with the folder named `signatures`.
3. In Setup → Plugins, click Enable for Email Signatures when it is not already enabled.
4. Verify the Email Signatures tab on a user profile and test generation/download.
5. In General settings, administrators can leave the GitHub update check enabled (default) or disable outbound release queries.
6. No manual database migration is required; existing configuration keys and values are preserved by the idempotent install hook.

## Release sequence

- Keep the version in `setup.php` and the single latest version entry/direct ZIP URL in `plugin.xml` synchronized.
- Update `CHANGELOG.md`.
- Create a matching semantic-version tag after merge; the package workflow attaches the ZIP to the Release.
