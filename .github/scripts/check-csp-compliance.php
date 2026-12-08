<?php

declare(strict_types=1);

/**
 * Scan production runtime sources for constructs rejected by GLPI's CSP.
 * This checks rendered markup tags, not JavaScript DOM property assignments
 * such as image.onerror, which are not HTML inline handlers.
 */

$root = dirname(__DIR__, 2);
$errors = [];
$files = [$root . '/setup.php'];

foreach (['templates', 'src', 'public/js'] as $directory) {
    $path = $root . '/' . $directory;
    if (!is_dir($path)) {
        $errors[] = "Required runtime directory is missing: {$directory}";
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $files[] = $file->getPathname();
        }
    }
}

$deprecatedPatterns = [
    '/\bon_change\b/i' => 'deprecated on_change option',
    '/\bconfirmaction\b/i' => 'deprecated confirmaction option',
    '/\baddConfirmationOnAction\s*\(/i' => 'deprecated Html::addConfirmationOnAction()',
    '/\bgetConfirmationOnActionScript\s*\(/i' => 'deprecated Html::getConfirmationOnActionScript()',
    '/\bHtml::link\s*\(/i' => 'deprecated Html::link()',
    '/\$\s*\.\s*globalEval\s*\(/i' => 'deprecated jQuery globalEval()',
    '/\bonclick\b.{0,3}=>/i' => 'inline onclick option',
];

foreach (array_unique($files) as $file) {
    if (!is_file($file) || !is_readable($file)) {
        $errors[] = 'Runtime source is missing or unreadable: ' . $file;
        continue;
    }

    $source = file_get_contents($file);
    if ($source === false) {
        $errors[] = 'Unable to read runtime source: ' . $file;
        continue;
    }

    if (preg_match_all('/<\/?[A-Za-z][^>]*>/s', $source, $tags) !== false) {
        foreach ($tags[0] as $tag) {
            if (preg_match('/\s+on[a-z][a-z0-9_-]*\s*=/i', $tag) === 1) {
                $errors[] = 'Inline event handler found in ' . $file . ': ' . trim($tag);
            }

            if (preg_match('/\bjavascript\s*:/i', $tag) === 1) {
                $errors[] = 'javascript: URL found in ' . $file . ': ' . trim($tag);
            }

            if (preg_match('/^<script\b/i', $tag) === 1
                && (preg_match('/\bnonce\b/i', $tag) !== 1 || preg_match('/csp_nonce\(\)/i', $tag) !== 1)
            ) {
                $errors[] = 'Script tag without csp_nonce() found in ' . $file . ': ' . trim($tag);
            }
        }
    }

    foreach ($deprecatedPatterns as $pattern => $description) {
        if (preg_match($pattern, $source) === 1) {
            $errors[] = $description . ' found in ' . $file;
        }
    }
}

$setup = file_get_contents($root . '/setup.php');
if (!is_string($setup) || preg_match("/'csp_compliant'\s*=>\s*true/", $setup) !== 1) {
    $errors[] = "setup.php must declare 'csp_compliant' => true only after the runtime scan passes.";
}

if ($errors !== []) {
    fwrite(
        STDERR,
        implode(PHP_EOL, array_map(
            static fn (string $error): string => '[CSP validation] ERROR: ' . $error,
            $errors
        )) . PHP_EOL
    );
    exit(1);
}

printf("GLPI CSP source scan passed across %d production files.\n", count(array_unique($files)));
