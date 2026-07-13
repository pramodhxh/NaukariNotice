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

        $url = rtrim(SITE_URL, '/') . '/job/' . rawurlencode($slug);

        $allowedSources = ['jobs', 'syllabus', 'admit_card', 'answer_key', 'result'];

        if (in_array($from, $allowedSources, true) && $from !== 'jobs') {
            $url .= '?from=' . rawurlencode($from);
        }

        return $url;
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

        $allowedSources = ['jobs', 'syllabus', 'admit_card', 'answer_key', 'result'];

        if (in_array($from, $allowedSources, true) && $from !== 'jobs') {
            $url .= '?from=' . rawurlencode($from);
        }

        return $url;
    }
}
