# HANDOFF — Email Signatures 1.8.3

## Delivery

- Plugin: Email Signatures (signatures)
- Version: 1.8.3
- Base: GLPI 11.x and GLPI 12.x
- Minimum PHP: 8.2
- License: GPL-3.0+

## Changes

- Extend PHP syntax and extension validation to PHP 8.2, 8.3, 8.4, 8.5 and 8.6; PHP 8.6 failures are no longer non-blocking.
- Add focused regression and security checks for filename handling, TTF/OTF validation, HTML escaping, email formatting, font metadata, authentication contracts and CSRF form tokens.
- Add CodeQL scanning for JavaScript/TypeScript and GitHub Actions; PHP is covered by PHPStan and runtime regression checks.
- Run parallel PHP lint and GLPI-aligned PHP-CS-Fixer checks with a bounded legacy formatting baseline for the existing runtime PHP code.
- Add PHPStan level 5 for the plugin's configuration, paths and update-checking services, with narrow GLPI core stubs for analysis.
- Keep Gitleaks and zizmor workflow auditing.
- Build the installable ZIP on pull requests, pushes and manual runs; retain the CI artifact for 30 days.
- On a matching semantic-version tag, publish or refresh the permanent ZIP asset on the GitHub Release.
- Replace remaining imagedestroy() calls with unset() for PHP 8.6 compatibility.
- Derive the download-completion cookie's Secure flag from Symfony Request so HTTP-only local GLPI installations remain supported.
- Document that uploaded templates and custom fonts are removed on a best-effort basis; symlinked data directories and file-removal failures can leave files behind.
- Keep plugin.xml pointed only at the latest release ZIP.

## Architecture and runtime

The production plugin structure remains unchanged. Runtime code stays under src/, templates/, public/, locales/, and the root GLPI plugin entry points. CI tooling, PHPStan stubs, tests and this handoff file remain development-only and are excluded from the installation ZIP.

No runtime dependencies or database schema changes are introduced.

## Validation

GitHub Actions provides:
- PHP lint and required extension checks across PHP 8.2–8.6.
- Contract, localization, PSR-4, JavaScript syntax and regression/security tests on PHP 8.2, 8.5 and 8.6.
- CodeQL for JavaScript/TypeScript and Actions; Gitleaks; zizmor; PHPStan level 5.
- ZIP root, contents and production-file validation.
- A permanent GitHub Release ZIP when a tag matches the plugin version.

Full runtime integration against live GLPI 11 and GLPI 12 installations still requires a dedicated GLPI/database test environment; metadata and static compatibility contracts are validated in CI.

## Deployment

1. Download signatures-1.8.3.zip from the GitHub Release.
2. Install or update it through Setup → Plugins → Upload a plugin, or extract it into the GLPI plugin directory with the folder named signatures.
3. In Setup → Plugins, click Enable for Email Signatures when it is not already enabled.
4. Verify the Email Signatures tab on a user profile and test generation/download.
5. No database migration is required. Existing configuration keys are preserved by the idempotent install hook.

## Release sequence

- Update the plugin version in setup.php.
- Keep the single latest version entry and direct ZIP URL in plugin.xml.
- Update CHANGELOG.md.
- Create a matching semantic-version tag after merge; the package workflow attaches the ZIP to the Release.
