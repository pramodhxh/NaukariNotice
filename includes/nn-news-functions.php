<?php
declare(strict_types=1);

// NN News publication dates are entered and displayed in Indian Standard Time.
// Keep MySQL NOW() aligned with those values without changing the rest of the portal.
date_default_timezone_set('Asia/Kolkata');
if (isset($conn) && $conn instanceof mysqli) {
    $conn->query("SET time_zone = '+05:30'");
}

if (!function_exists('nnNewsEscape')) {
    function nnNewsEscape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('nnNewsRequestSlug')) {
    function nnNewsRequestSlug(): string
    {
        $slug = trim(rawurldecode((string) ($_GET['slug'] ?? '')));
        if ($slug !== '') {
            return trim($slug, '/');
        }

        $requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        if (preg_match('#/nn-news/([^/]+)/?$#i', $requestPath, $match)) {
            return trim(rawurldecode((string) $match[1]), '/');
        }

        return '';
    }
}

if (!function_exists('nnNewsTableExists')) {
    function nnNewsTableExists(mysqli $conn, string $table): bool
    {
        $safe = $conn->real_escape_string($table);
        $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
        return $result instanceof mysqli_result && $result->num_rows > 0;
    }
}

if (!function_exists('nnNewsReady')) {
    function nnNewsReady(mysqli $conn): bool
    {
        return nnNewsTableExists($conn, 'nn_news_posts')
            && nnNewsTableExists($conn, 'nn_news_categories')
            && nnNewsTableExists($conn, 'nn_news_likes')
            && nnNewsTableExists($conn, 'nn_news_comments');
    }
}

if (!function_exists('nnNewsSlug')) {
    function nnNewsSlug(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/i', '-', $value) ?? '';
        return trim($value, '-') ?: 'news';
    }
}

if (!function_exists('nnNewsUniqueSlug')) {
    function nnNewsUniqueSlug(mysqli $conn, string $value, int $excludeId = 0): string
    {
        $base = nnNewsSlug($value);
        $slug = $base;
        $suffix = 2;
        $sql = 'SELECT id FROM nn_news_posts WHERE slug = ?' . ($excludeId > 0 ? ' AND id <> ?' : '') . ' LIMIT 1';
        $stmt = $conn->prepare($sql);
        while (true) {
            if ($excludeId > 0) {
                $stmt->bind_param('si', $slug, $excludeId);
            } else {
                $stmt->bind_param('s', $slug);
            }
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc()) return $slug;
            $slug = $base . '-' . $suffix++;
        }
    }
}

if (!function_exists('nnNewsBaseUrl')) {
    function nnNewsBaseUrl(): string
    {
        return defined('SITE_URL') ? rtrim((string) SITE_URL, '/') : '';
    }
}

if (!function_exists('nnNewsPostUrl')) {
    function nnNewsPostUrl(array $post): string
    {
        return nnNewsBaseUrl() . '/nn-news/' . rawurlencode((string) ($post['slug'] ?? ''));
    }
}

if (!function_exists('nnNewsImageUrl')) {
    function nnNewsImageUrl(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') return '';
        if (preg_match('#^https?://#i', $path)) return $path;
        return nnNewsBaseUrl() . '/' . ltrim($path, '/');
    }
}

if (!function_exists('nnNewsExcerpt')) {
    function nnNewsExcerpt(array $post, int $length = 155): string
    {
        $value = trim((string) ($post['excerpt'] ?? ''));
        if ($value === '') {
            $value = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($post['content'] ?? ''))) ?? '');
        }
        return mb_strimwidth($value, 0, $length, '…', 'UTF-8');
    }
}

if (!function_exists('nnNewsDate')) {
    function nnNewsDate(?string $value, string $format = 'M j, Y'): string
    {
        $timestamp = strtotime((string) $value);
        return $timestamp ? date($format, $timestamp) : '';
    }
}

if (!function_exists('nnNewsCountLabel')) {
    function nnNewsCountLabel(int $number): string
    {
        if ($number >= 1000000) return number_format($number / 1000000, 1) . 'M';
        if ($number >= 1000) return number_format($number / 1000, 1) . 'K';
        return (string) $number;
    }
}

if (!function_exists('nnNewsSession')) {
    function nnNewsSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }
    }
}

if (!function_exists('nnNewsCsrfToken')) {
    function nnNewsCsrfToken(): string
    {
        nnNewsSession();
        if (empty($_SESSION['nn_news_csrf'])) {
            $_SESSION['nn_news_csrf'] = bin2hex(random_bytes(24));
        }
        return (string) $_SESSION['nn_news_csrf'];
    }
}

if (!function_exists('nnNewsVerifyCsrf')) {
    function nnNewsVerifyCsrf(?string $token): bool
    {
        nnNewsSession();
        return isset($_SESSION['nn_news_csrf'])
            && is_string($token)
            && hash_equals((string) $_SESSION['nn_news_csrf'], $token);
    }
}

if (!function_exists('nnNewsVisitorHash')) {
    function nnNewsVisitorHash(): string
    {
        $cookieName = 'nn_news_reader';
        $token = (string) ($_COOKIE[$cookieName] ?? '');
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            $token = bin2hex(random_bytes(24));
            if (!headers_sent()) {
                setcookie($cookieName, $token, [
                    'expires' => time() + 31536000,
                    'path' => '/',
                    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
        }
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return hash('sha256', $token . '|' . $ip);
    }
}

if (!function_exists('nnNewsYoutubeEmbed')) {
    function nnNewsYoutubeEmbed(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '') return '';
        $patterns = [
            '#youtu\.be/([a-zA-Z0-9_-]{6,})#',
            '#youtube\.com/(?:watch\?v=|embed/|shorts/)([a-zA-Z0-9_-]{6,})#',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $match)) {
                return 'https://www.youtube-nocookie.com/embed/' . rawurlencode($match[1]);
            }
        }
        return '';
    }
}

if (!function_exists('nnNewsUpload')) {
    function nnNewsUpload(array $file, string $kind): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The selected media file could not be uploaded.');
        }

        $isVideo = $kind === 'video';
        $maxBytes = $isVideo ? 20 * 1024 * 1024 : 5 * 1024 * 1024;
        if ((int) ($file['size'] ?? 0) > $maxBytes) {
            throw new RuntimeException($isVideo ? 'Video must be 20 MB or smaller.' : 'Image must be 5 MB or smaller.');
        }

        $allowed = $isVideo
            ? ['video/mp4' => 'mp4', 'video/webm' => 'webm']
            : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file((string) $file['tmp_name']);
        if (!isset($allowed[$mime])) {
            throw new RuntimeException($isVideo ? 'Only MP4 and WebM videos are allowed.' : 'Only JPG, PNG and WebP images are allowed.');
        }

        $folder = 'uploads/news/' . ($isVideo ? 'videos' : 'images');
        $absoluteFolder = dirname(__DIR__) . '/' . $folder;
        if (!is_dir($absoluteFolder) && !mkdir($absoluteFolder, 0755, true) && !is_dir($absoluteFolder)) {
            throw new RuntimeException('Unable to create the news media directory.');
        }
        $filename = date('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
        if (!move_uploaded_file((string) $file['tmp_name'], $absoluteFolder . '/' . $filename)) {
            throw new RuntimeException('Unable to save the uploaded media file.');
        }
        return $folder . '/' . $filename;
    }
}

