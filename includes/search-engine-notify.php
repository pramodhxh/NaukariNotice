<?php
declare(strict_types=1);

/**
 * Submit one or more public URLs to IndexNow-compatible search engines.
 * Failures are logged and never interrupt publishing.
 */
function nnNotifyIndexNow(array $urls): bool
{
    if (!defined('SITE_URL')) return false;

    $siteUrl = rtrim((string) SITE_URL, '/');
    $host = (string) parse_url($siteUrl, PHP_URL_HOST);
    if ($host === '') return false;

    $key = '7f9a6b2c4d8e1f305a7c9e2b6d4f8a10';
    $keyLocation = $siteUrl . '/' . $key . '.txt';

    $cleanUrls = [];
    foreach ($urls as $url) {
        $url = trim((string) $url);
        if ($url === '') continue;
        if (strpos($url, $siteUrl . '/') !== 0 && $url !== $siteUrl) continue;
        $cleanUrls[$url] = true;
        if (count($cleanUrls) >= 100) break;
    }

    if (!$cleanUrls) return false;

    $payload = json_encode([
        'host' => $host,
        'key' => $key,
        'keyLocation' => $keyLocation,
        'urlList' => array_keys($cleanUrls),
    ], JSON_UNESCAPED_SLASHES);

    if ($payload === false) return false;

    if (function_exists('curl_init')) {
        $ch = curl_init('https://api.indexnow.org/indexnow');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_USERAGENT => 'NaukariNotice-IndexNow/1.0',
        ]);
        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($status >= 200 && $status < 300) return true;
        error_log('IndexNow submission failed. HTTP ' . $status . ($error !== '' ? ': ' . $error : ''));
        return false;
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json; charset=utf-8\r\nUser-Agent: NaukariNotice-IndexNow/1.0\r\n",
            'content' => $payload,
            'timeout' => 5,
            'ignore_errors' => true,
        ],
    ]);

    $result = @file_get_contents('https://api.indexnow.org/indexnow', false, $context);
    if ($result !== false) return true;

    error_log('IndexNow submission failed: no HTTP transport available or request rejected.');
    return false;
}
