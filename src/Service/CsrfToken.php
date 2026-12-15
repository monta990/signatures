<?php

declare(strict_types=1);

namespace GlpiPlugin\Signatures\Service;

use Session;

/**
 * Provides the legacy CSRF token only on GLPI versions that still require it.
 *
 * GLPI 12+ manages CSRF protection in the framework and must not call the
 * removed Session::getNewCSRFToken() API.
 */
final class CsrfToken
{
    /**
     * Resolve the legacy token using an injectable provider for regression tests.
     *
     * @param string   $glpiVersion          Installed GLPI version.
     * @param callable $legacyTokenProvider  Legacy token provider.
     */
    public static function forVersion(string $glpiVersion, callable $legacyTokenProvider): string
    {
        if (version_compare($glpiVersion, '12.0.0', '>=')) {
            return '';
        }

        return (string) $legacyTokenProvider();
    }

    public static function get(): string
    {
        return self::forVersion(GLPI_VERSION, static fn(): string => Session::getNewCSRFToken());
    }
}
