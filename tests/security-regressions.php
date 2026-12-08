<?php

declare(strict_types=1);

namespace {
    final class Config
    {
        /** @var array<string, mixed> */
        public static array $values = ['check_for_updates' => '0'];

        /** @return array<string, mixed> */
        public static function getConfigurationValues(string $context): array
        {
            return self::$values;
        }
    }
}

namespace GlpiPlugin\Signatures\Service {
    final class UpdateChecker
    {
        public static int $calls = 0;

        public static function latest(): ?string
        {
            self::$calls++;
            return '9.9.9';
        }
    }
}

namespace {
    use GlpiPlugin\Signatures\Config as PluginConfig;
    use GlpiPlugin\Signatures\Service\ConfigPage;
    use GlpiPlugin\Signatures\Service\UpdateChecker;

    require_once dirname(__DIR__) . '/src/Config.php';
    require_once dirname(__DIR__) . '/src/Service/ConfigPage.php';

    $checks = 0;
    $assert = static function (bool $condition, string $message) use (&$checks): void {
        if (!$condition) {
            throw new RuntimeException('FAILED: ' . $message);
        }
        $checks++;
        fwrite(STDOUT, "[OK] {$message}\n");
    };

    $assert(ConfigPage::normalizeWhatsAppCountryCode('+52') === '52', 'Country code normalization strips a leading plus sign');
    $assert(
        ConfigPage::normalizeWhatsAppCountryCode(' +52 (662) 123-4567 ') === '52662',
        'Country code normalization strips non-digits and caps persisted values at five digits'
    );
    $assert(
        ConfigPage::normalizeWhatsAppCountryCode(['52']) === '',
        'Country code normalization rejects non-scalar request values'
    );

    $assert(
        PluginConfig::getLatestReleaseVersion() === null && UpdateChecker::$calls === 0,
        'Disabling update checks prevents any call to the outbound GitHub checker'
    );

    Config::$values['check_for_updates'] = '1';
    PluginConfig::invalidate();
    $assert(
        PluginConfig::getLatestReleaseVersion() === '9.9.9' && UpdateChecker::$calls === 1,
        'Enabling update checks restores the cached release-check service path'
    );

    $setup = file_get_contents(dirname(__DIR__) . '/setup.php');
    $template = file_get_contents(dirname(__DIR__) . '/templates/config_form.html.twig');
    $javascript = file_get_contents(dirname(__DIR__) . '/public/js/signatures-config.js');
    $configSource = file_get_contents(dirname(__DIR__) . '/src/Config.php');

    $assert(
        is_string($setup) && preg_match("/'csp_compliant'\\s*=>\\s*true/", $setup) === 1,
        'Plugin declares strict GLPI CSP compatibility'
    );
    $assert(
        is_string($template)
            && !preg_match('/<[^>]+\\son[a-z][a-z0-9_-]*\\s*=/is', $template)
            && str_contains($template, 'data-sig-preview-target')
            && str_contains($template, 'data-sig-digits-only'),
        'Configuration template uses data attributes instead of inline event handlers'
    );
    $assert(
        is_string($javascript)
            && !str_contains($javascript, 'window.preview')
            && str_contains($javascript, "document.addEventListener('change'")
            && str_contains($javascript, "document.addEventListener('input'"),
        'Template preview and numeric normalization use delegated CSP-safe listeners without a global function'
    );
    $assert(
        is_string($configSource)
            && str_contains($configSource, "self::get('check_for_updates', '1')")
            && str_contains($configSource, 'return UpdateChecker::latest();'),
        'Update-check opt-out is enforced in the shared configuration service before network access'
    );

    printf("\n%d CSP and security regression checks passed.\n", $checks);
}
