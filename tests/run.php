<?php
declare(strict_types=1);

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (($severity & (E_DEPRECATED | E_USER_DEPRECATED)) !== 0) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    return false;
});

if (!function_exists('__')) {
    function __(string $message, string $domain = ''): string
    {
        return $message;
    }
}

require_once dirname(__DIR__) . '/src/Signature.php';
require_once dirname(__DIR__) . '/src/Service/CsrfToken.php';

$checks = 0;
$assert = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException('FAILED: ' . $message);
    }
    $checks++;
    fwrite(STDOUT, "[OK] {$message}\n");
};

$assert(\GlpiPlugin\Signatures\Signature::sanitizeFilename('José Álvarez') === 'Jose_Alvarez', 'Filename sanitization transliterates accents and removes unsafe characters');
$assert(\GlpiPlugin\Signatures\Signature::sanitizeFilename('***', 'user-42') === 'user-42', 'Filename sanitization applies the fallback for empty safe names');
$assert(\GlpiPlugin\Signatures\Signature::sanitizeFontFilename('../custom font.ttf') === 'custom_font.ttf', 'Font upload filename is reduced to a safe basename');
$assert(\GlpiPlugin\Signatures\Signature::sanitizeFontFilename('payload.php') === null, 'Font upload rejects non-TTF and non-OTF extensions');

$emailHtml = \GlpiPlugin\Signatures\Signature::buildEmailHtml(
    "Hello {nombre}\n**bold** *italic* __underlined__",
    'Footer {nombre}',
    ['{nombre}' => '<img src=x onerror=alert(1)>']
);
$assert(str_contains($emailHtml, '&lt;img src=x onerror=alert(1)&gt;') && !str_contains($emailHtml, '<img'), 'Email variables are HTML-escaped before rendering');
$assert(
    str_contains($emailHtml, '<span style="font-weight:bold">bold</span>')
        && str_contains($emailHtml, '<span style="font-style:italic">italic</span>')
        && str_contains($emailHtml, '<span style="text-decoration:underline">underlined</span>'),
    'Email formatting supports bold, italic and underline without unsafe HTML input'
);
$assert(str_contains($emailHtml, '<br') && str_contains($emailHtml, 'Footer'), 'Email body line breaks and footer are rendered');

$testEmailHtml = \GlpiPlugin\Signatures\Signature::buildEmailHtml('Sample', '', [], true);
$assert(str_contains($testEmailHtml, 'test email sent from the plugin configuration'), 'Test email mode includes its warning banner');

$fontPath = dirname(__DIR__) . '/public/fonts/AvenirBlack.ttf';
$fontName = \GlpiPlugin\Signatures\Signature::readFontDisplayName($fontPath);
$assert(str_contains($fontName, 'Avenir'), 'Built-in TTF font metadata can be read');

$updateCheckerSource = file_get_contents(dirname(__DIR__) . '/src/Service/UpdateChecker.php');
$assert(
    is_string($updateCheckerSource)
        && str_contains($updateCheckerSource, 'http_get_last_response_headers')
        && str_contains($updateCheckerSource, "get_defined_vars()['http_response_header']"),
    'Update checker uses the PHP 8.4+ response-header API with a PHP 8.2–8.3 fallback'
);
$assert(
    is_string($updateCheckerSource)
        && str_contains($updateCheckerSource, "User-Agent: GLPI-Signatures\\r\\n")
        && !str_contains($updateCheckerSource, 'GLPI-Signatures/1.8.3')
        && str_contains($updateCheckerSource, 'X-GitHub-Api-Version: 2026-03-10'),
    'Update checker identifies the application without embedding its release version and pins the GitHub API contract'
);

$signatureSource = file_get_contents(dirname(__DIR__) . '/src/Signature.php');
$configSource = file_get_contents(dirname(__DIR__) . '/src/Service/ConfigPage.php');
$downloadController = file_get_contents(dirname(__DIR__) . '/src/Controller/DownloadController.php');
$sendController = file_get_contents(dirname(__DIR__) . '/src/Controller/SendController.php');
$userTemplate = file_get_contents(dirname(__DIR__) . '/templates/user_tab.html.twig');
$configTemplate = file_get_contents(dirname(__DIR__) . '/templates/config_form.html.twig');

$assert(
    is_string($signatureSource) && !str_contains($signatureSource, 'imagedestroy(')
        && is_string($configSource) && !str_contains($configSource, 'imagedestroy('),
    'No deprecated imagedestroy() calls remain in image lifecycle code'
);
$assert(
    is_string($downloadController)
        && str_contains($downloadController, 'Session::checkLoginUser()')
        && str_contains($downloadController, "Session::haveRight('config', UPDATE)")
        && str_contains($downloadController, '$request->isSecure()'),
    'Download route preserves user authorization and derives cookie security from the request'
);
$assert(
    is_string($sendController)
        && str_contains($sendController, "methods: ['POST']")
        && str_contains($sendController, 'Session::checkLoginUser()'),
    'Email send route remains authenticated and POST-only'
);
$userTabSource = file_get_contents(dirname(__DIR__) . '/src/UserTab.php');
$legacyTokenProvider = static fn (): string => 'glpi11-test-token';
$assert(
    \\GlpiPlugin\\Signatures\\Service\\CsrfToken::forVersion('11.0.0', $legacyTokenProvider) === 'glpi11-test-token',
    'GLPI 11 receives the legacy CSRF token from the provider'
);
$assert(
    \\GlpiPlugin\\Signatures\\Service\\CsrfToken::forVersion(
        '12.0.0',
        static function (): string {
            throw new RuntimeException('Legacy CSRF API must not be called on GLPI 12');
        }
    ) === '',
    'GLPI 12 never invokes the legacy CSRF token provider'
);
$assert(
    \\GlpiPlugin\\Signatures\\Service\\CsrfToken::forVersion(
        '13.0.0',
        static function (): string {
            throw new RuntimeException('Legacy CSRF API must not be called on GLPI 13');
        }
    ) === '',
    'GLPI 13 never invokes the removed legacy CSRF token provider'
);
$assert(
    is_string($configSource)
        && str_contains($configSource, 'CsrfToken::get()')
        && is_string($userTabSource = file_get_contents(dirname(__DIR__) . '/src/UserTab.php'))
        && str_contains($userTabSource, 'CsrfToken::get()'),
    'Both configuration and user-tab renderers use the tested version-aware CSRF provider'
);
$assert(
    is_string($userTemplate)
        && str_contains($userTemplate, 'csrf_token is not empty')
        && is_string($configTemplate)
        && str_contains($configTemplate, 'csrf_token is not empty')
        && str_contains($configTemplate, 'test_csrf_token is not empty'),
    'User, configuration and test-email forms emit CSRF inputs only when a legacy token exists'
);

$configurationJavascript = file_get_contents(dirname(__DIR__) . '/public/js/signatures-config.js');
$assert(
    is_string($configurationJavascript)
        && str_contains($configurationJavascript, 'if (btn.dataset.sigPostCsrf)')
        && str_contains($configurationJavascript, "addHidden('_glpi_csrf_token', btn.dataset.sigPostCsrf)"),
    'Delete actions submit a legacy CSRF token only when GLPI 11 supplied one'
);
fwrite(STDOUT, sprintf("\n%d focused regression and security checks passed.\n", $checks));
