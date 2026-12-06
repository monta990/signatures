<?php
declare(strict_types=1);

namespace GlpiPlugin\Signatures\Service;

use GlpiPlugin\Signatures\Paths;

final class UpdateChecker
{
   private const CACHE_TTL = 21600;
   private const API_URL = 'https://api.github.com/repos/monta990/signatures/releases/latest';

   public static function latest(): ?string
   {
      $cacheDir = Paths::cacheDir();
      $cache = $cacheDir . '/release_cache.json';
      $staleVersion = null;

      if (is_file($cache) && is_readable($cache)) {
         $cached = json_decode((string)@file_get_contents($cache), true);
         if (is_array($cached) && !empty($cached['version'])) {
            $candidate = (string)$cached['version'];
            if (preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $candidate)) {
               $staleVersion = $candidate;
               if (!empty($cached['checked_at']) && (time() - (int)$cached['checked_at']) < self::CACHE_TTL) {
                  return $candidate;
               }
            }
         }
      }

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
         if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $header, $m)) {
            $status = (int)$m[1];
         }
      }

      if ($json === false || $status !== 200) {
         return $staleVersion;
      }

      $data = json_decode($json, true);
      if (!is_array($data) || empty($data['tag_name']) || !empty($data['draft']) || !empty($data['prerelease'])) {
         return $staleVersion;
      }

      $version = preg_replace('/^[vV]/', '', trim((string)$data['tag_name']));
      if (!is_string($version) || !preg_match('/^\d+\.\d+\.\d+$/', $version)) {
         return $staleVersion;
      }

      if (!is_dir($cacheDir) && !@mkdir($cacheDir, 0750, true) && !is_dir($cacheDir)) {
         return $version;
      }

      $payload = json_encode([
         'checked_at' => time(),
         'version' => $version,
      ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

      if (is_string($payload)) {
         $tmp = $cache . '.' . bin2hex(random_bytes(6)) . '.tmp';
         if (@file_put_contents($tmp, $payload, LOCK_EX) !== false) {
            @chmod($tmp, 0640);
            if (!@rename($tmp, $cache)) {
               @unlink($tmp);
            }
         }
      }

      return $version;
   }
}
