<?php

declare(strict_types=1);

namespace {
    define(
        'SIGNATURES_UPDATE_CHECKER_TEST_CACHE',
        sys_get_temp_dir() . '/signatures-update-checker-backoff-' . getmypid()
    );
}

namespace GlpiPlugin\Signatures {
    final class Paths
    {
        public static function cacheDir(): string
        {
            return SIGNATURES_UPDATE_CHECKER_TEST_CACHE;
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/src/Service/UpdateChecker.php';

    use GlpiPlugin\Signatures\Service\UpdateChecker;

    $cacheDir = SIGNATURES_UPDATE_CHECKER_TEST_CACHE;
    $cacheFile = $cacheDir . '/release_cache.json';

    if (is_file($cacheFile)) {
        unlink($cacheFile);
    }
    if (is_dir($cacheDir)) {
        rmdir($cacheDir);
    }

    $checks = 0;
    $assert = static function (bool $condition, string $message) use (&$checks): void {
        if (!$condition) {
            throw new RuntimeException('FAILED: ' . $message);
        }
        $checks++;
        fwrite(STDOUT, "[OK] {$message}\n");
    };

    try {
        $failedCalls = 0;
        $failedRequest = static function () use (&$failedCalls): array {
            $failedCalls++;
            return ['body' => false, 'status' => 0];
        };

        $assert(UpdateChecker::latest($failedRequest) === null, 'Initial GitHub failure returns no unknown release version');
        $initialCache = json_decode((string)file_get_contents($cacheFile), true);
        $assert(
            is_array($initialCache)
                && array_key_exists('version', $initialCache)
                && $initialCache['version'] === null
                && isset($initialCache['checked_at']),
            'Initial GitHub failure writes a negative cache entry'
        );
        $assert(
            UpdateChecker::latest($failedRequest) === null && $failedCalls === 1,
            'Repeated configuration requests do not retry a failed lookup within the six-hour backoff'
        );

        file_put_contents($cacheFile, json_encode([
            'checked_at' => time() - 21601,
            'version' => '1.8.2',
        ]));

        $assert(
            UpdateChecker::latest($failedRequest) === '1.8.2' && $failedCalls === 2,
            'A failed refresh preserves the last known valid release version'
        );
        $staleCache = json_decode((string)file_get_contents($cacheFile), true);
        $assert(
            is_array($staleCache)
                && ($staleCache['version'] ?? null) === '1.8.2'
                && (int)($staleCache['checked_at'] ?? 0) >= time() - 5,
            'A failed refresh advances checked_at while keeping the stale version'
        );
        $assert(
            UpdateChecker::latest($failedRequest) === '1.8.2' && $failedCalls === 2,
            'The stale version is returned without another network attempt during backoff'
        );

        $successCalls = 0;
        file_put_contents($cacheFile, json_encode([
            'checked_at' => time() - 21601,
            'version' => '1.8.2',
        ]));
        $successRequest = static function () use (&$successCalls): array {
            $successCalls++;
            return [
                'body' => '{"tag_name":"1.8.4","draft":false,"prerelease":false}',
                'status' => 200,
            ];
        };

        $assert(
            UpdateChecker::latest($successRequest) === '1.8.4' && $successCalls === 1,
            'A successful refresh replaces the stale release version'
        );
        $assert(
            UpdateChecker::latest($successRequest) === '1.8.4' && $successCalls === 1,
            'Successful release checks also remain cached for six hours'
        );
    } finally {
        if (is_file($cacheFile)) {
            unlink($cacheFile);
        }
        if (is_dir($cacheDir)) {
            rmdir($cacheDir);
        }
    }

    printf("\n%d update-check backoff regression checks passed.\n", $checks);
}
