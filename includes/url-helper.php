<?php
/**
 * NaukariNotice public URL helpers.
 */

if (!function_exists('jobPublicUrl')) {
    function jobPublicUrl(array $job, string $from = 'jobs'): string
    {
        $slug = trim((string) ($job['slug'] ?? ''));

        if ($slug === '') {
            $slug = 'job-' . (int) ($job['id'] ?? 0);
        }

        return rtrim(SITE_URL, '/') . '/' . jobRelativeUrl($job, $from);
    }
}

if (!function_exists('jobRelativeUrl')) {
    function jobRelativeUrl(array $job, string $from = 'jobs'): string
    {
        $slug = trim((string) ($job['slug'] ?? ''));

        if ($slug === '') {
            $slug = 'job-' . (int) ($job['id'] ?? 0);
        }

        $url = 'job/' . rawurlencode($slug);
        $fragmentMap = [
            'syllabus' => 'important-links-syllabus',
            'admit_card' => 'important-links-admit-card',
            'answer_key' => 'important-links-answer-key',
            'result' => 'important-links-result',
        ];

        if (isset($fragmentMap[$from])) {
            $url .= '#' . $fragmentMap[$from];
        }

        return $url;
    }
}

if (!function_exists('contentTypeRoute')) {
    function contentTypeRoute(string $contentType): string
    {
        $routes = [
            'result' => 'result',
            'admit_card' => 'admit-card',
            'answer_key' => 'answer-key',
            'syllabus' => 'syllabus',
            'admission' => 'admission',
            'scholarship' => 'scholarship',
            'scheme' => 'scheme',
            'important_link' => 'important-link',
        ];

        return $routes[$contentType] ?? '';
    }
}

if (!function_exists('contentRelativeUrl')) {
    function contentRelativeUrl(array $content, string $contentType = ''): string
    {
        $contentType = $contentType !== ''
            ? $contentType
            : trim((string) ($content['content_type'] ?? ''));
        $route = contentTypeRoute($contentType);

        if ($route === '') return '';

        $slug = trim((string) ($content['slug'] ?? ''));
        if ($slug === '') {
            $slug = 'content-' . (int) ($content['id'] ?? 0);
        }

        return $route . '/' . rawurlencode($slug);
    }
}

if (!function_exists('contentPublicUrl')) {
    function contentPublicUrl(array $content, string $contentType = ''): string
    {
        $relativeUrl = contentRelativeUrl($content, $contentType);
        return $relativeUrl === '' ? '' : rtrim(SITE_URL, '/') . '/' . $relativeUrl;
    }
}

if (!function_exists('publicPageUrl')) {
    function publicPageUrl(string $path, int $page = 1, array $parameters = []): string
    {
        $path = '/' . ltrim($path, '/');
        $parameters = array_filter(
            $parameters,
            static fn($value): bool => $value !== null && $value !== ''
        );

        if ($page > 1) $parameters['page'] = $page;
        else unset($parameters['page']);

        $url = rtrim(SITE_URL, '/') . $path;
        return $parameters === []
            ? $url
            : $url . '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    }
}
