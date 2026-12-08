<?php
declare(strict_types=1);

namespace GlpiPlugin\Signatures\Service;

use GlpiPlugin\Signatures\Paths;

final class UpdateChecker
{
   private const CACHE_TTL = 21600;
   private const API_URL = 'https://api.github.com/repos/monta990/signatures/releases/latest';

   /**
    * Returns the latest stable release version.
    *
    * Both successful and failed attempts are cached for six hours. A valid
    * previous version is retained and returned if GitHub is unavailable.
    *
    * @param callable(): array{body: string|false, status: int}|null $request
    *        Optional internal request seam used by deterministic regression tests.
    */
   public static function latest(?callable $request = null): ?string
   {
      $cacheDir = Paths::cacheDir();
      $cache = $cacheDir . '/release_cache.json';
      $staleVersion = null;

      if (is_file($cache) && is_readable($cache)) {
         $cached = json_decode((string)@file_get_contents($cache), true);
         if (is_array($cached)) {
            $candidate = $cached['version'] ?? null;
            if (
               is_string($candidate)
               && preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $candidate) === 1
            ) {
               $staleVersion = $candidate;
            }

            // checked_at represents the last attempt, not only the last success.
            // A null version is a negative cache entry for the initial failure case.
            $checkedAt = isset($cached['checked_at']) && is_numeric($cached['checked_at'])
               ? (int)$cached['checked_at']
               : 0;
            $cacheAge = time() - $checkedAt;
            if ($checkedAt > 0 && $cacheAge >= 0 && $cacheAge < self::CACHE_TTL) {
               return $staleVersion;
            }
         }
      }

      try {
         $response = $request !== null ? $request() : self::requestGithub();
      } catch (\Throwable) {
         $response = ['body' => false, 'status' => 0];
      }

      $json = $response['body'] ?? false;
      $status = $response['status'] ?? 0;

      if (!is_string($json) || $status !== 200) {
         self::storeCache($cacheDir, $cache, $staleVersion);
         return $staleVersion;
      }

      $data = json_decode($json, true);
      if (
         !is_array($data)
         || !isset($data['tag_name'])
         || !is_string($data['tag_name'])
         || trim($data['tag_name']) === ''
         || !empty($data['draft'])
         || !empty($data['prerelease'])
      ) {
         self::storeCache($cacheDir, $cache, $staleVersion);
         return $staleVersion;
      }

      $version = preg_replace('/^[vV]/', '', trim($data['tag_name']));
      if (!is_string($version) || preg_match('/^\d+\.\d+\.\d+$/', $version) !== 1) {
         self::storeCache($cacheDir, $cache, $staleVersion);
         return $staleVersion;
      }

      self::storeCache($cacheDir, $cache, $version);

      return $version;
   }

   /**
    * @return array{body: string|false, status: int}
    */
   private static function requestGithub(): array
   {
      // Use a stable application identifier, independent of plugin releases.
      // Pin the GitHub REST contract deliberately; update after reviewing API breaking changes.
      $context = stream_context_create([
         'http' => [
            'method' => 'GET',
            'header' => "User-Agent: GLPI-Signatures\r\nAccept: application/vnd.github+json\r\nX-GitHub-Api-Version: 2026-03-10\r\n",
            'timeout' => 4,
            'ignore_errors' => true,
         ],
      ]);

      $json = @file_get_contents(self::API_URL, false, $context, 0, 65536);
      $status = 0;

      // PHP 8.5 deprecated the local $http_response_header variable.
      // Prefer the supported API (introduced in PHP 8.4); retain a dynamic
      // variable fallback for PHP 8.2–8.3 without directly referencing the
      // deprecated variable in source code.
      $responseHeaders = function_exists('http_get_last_response_headers')
         ? http_get_last_response_headers()
         : (get_defined_vars()['http_response_header'] ?? []);

      if (!is_array($responseHeaders)) {
         $responseHeaders = [];
      }

      foreach ($responseHeaders as $header) {
         if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $header, $matches) === 1) {
            $status = (int)$matches[1];
         }
      }

      return [
         'body' => $json,
         'status' => $status,
      ];
   }

   private static function storeCache(string $cacheDir, string $cache, ?string $version): void
   {
      if (!is_dir($cacheDir) && !@mkdir($cacheDir, 0750, true) && !is_dir($cacheDir)) {
         return;
      }

      $payload = json_encode([
         'checked_at' => time(),
         'version' => $version,
      ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

      if (!is_string($payload)) {
         return;
      }

      try {
         $tmp = $cache . '.' . bin2hex(random_bytes(6)) . '.tmp';
      } catch (\Throwable) {
         return;
      }

      if (@file_put_contents($tmp, $payload, LOCK_EX) !== false) {
         @chmod($tmp, 0640);
         if (!@rename($tmp, $cache)) {
            @unlink($tmp);
         }
      }
   }
}
