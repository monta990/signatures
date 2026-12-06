<?php
declare(strict_types=1);

namespace {
    if (!defined('GLPI_PLUGIN_DOC_DIR')) {
        define('GLPI_PLUGIN_DOC_DIR', sys_get_temp_dir());
    }
    if (!defined('GLPI_PLUGINS_DIRECTORIES')) {
        define('GLPI_PLUGINS_DIRECTORIES', ['/var/www/glpi/plugins']);
    }
    /** @var array{root_doc?: string} $CFG_GLPI */
    $CFG_GLPI = [];
    if (!function_exists('plugin_signatures_getDefaults')) {
        /** @return array<string, mixed> */
        function plugin_signatures_getDefaults(): array
        {
            return [];
        }
    }
    if (!class_exists('Config', false)) {
        class Config
        {
            /** @return array<string, mixed> */
            public static function getConfigurationValues(string $context): array
            {
                return [];
            }
        }
    }
}
