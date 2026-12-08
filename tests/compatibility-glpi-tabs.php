<?php

declare(strict_types=1);

/**
 * Contract shim for the CommonGLPI extension signatures used by UserTab.
 * These declarations were checked against upstream GLPI 11.0/bugfixes and
 * 12.0/bugfixes CommonGLPI.php at the commits linked in the pull request.
 */
class CommonGLPI
{
    public static function getTypeName($nb = 0)
    {
        return '';
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        return false;
    }
}

require_once dirname(__DIR__) . '/src/UserTab.php';

$checks = 0;
$assert = static function (bool $condition, string $message) use (&$checks): void {
    if (!$condition) {
        throw new RuntimeException('FAILED: ' . $message);
    }
    $checks++;
    fwrite(STDOUT, "[OK] {$message}\n");
};

$assert(is_subclass_of(\GlpiPlugin\Signatures\UserTab::class, CommonGLPI::class), 'UserTab loads as a CommonGLPI extension');

$expected = [
    'getTypeName' => ['static' => true, 'parameters' => ['nb']],
    'getTabNameForItem' => ['static' => false, 'parameters' => ['item', 'withtemplate']],
    'displayTabContentForItem' => ['static' => true, 'parameters' => ['item', 'tabnum', 'withtemplate']],
];

foreach ($expected as $methodName => $contract) {
    $method = new ReflectionMethod(\GlpiPlugin\Signatures\UserTab::class, $methodName);
    $parameters = array_map(
        static fn (ReflectionParameter $parameter): string => $parameter->getName(),
        $method->getParameters()
    );
    $assert($method->isStatic() === $contract['static'], $methodName . ' retains the GLPI static/non-static contract');
    $assert($parameters === $contract['parameters'], $methodName . ' retains the GLPI parameter contract');
}

printf("\n%d GLPI tab compatibility contract checks passed.\n", $checks);
