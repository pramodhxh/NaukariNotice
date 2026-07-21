<?php
declare(strict_types=1);

include '../../includes/auth.php';
include '../../includes/db.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function npReply(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function npPublicHttpsUrl(string $url): bool
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
    $parts = parse_url($url);
    if (($parts['scheme'] ?? '') !== 'https') return false;
    $host = strtolower((string) ($parts['host'] ?? ''));
    if ($host === '' || $host === 'localhost') return false;
    $ips = gethostbynamel($host) ?: [];
    if ($ips === []) return false;
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return false;
    }
    return true;
}

function npDownload(string $url): array
{
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL is required.');
    $body = '';
    $limit = 20 * 1024 * 1024;
    $headers = [];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 35,
        CURLOPT_USERAGENT => 'NaukariNotice-Free-Notification-Parser/1.1',
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$headers): int {
            $headers[] = trim($line);
            return strlen($line);
        },
        CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body, $limit): int {
            if (strlen($body) + strlen($chunk) > $limit) return 0;
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    $ok = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $type = strtolower(trim((string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE)));
    $error = curl_error($ch);
    curl_close($ch);

    if ($status >= 300 && $status < 400) throw new RuntimeException('Paste the final direct notification URL instead of a redirecting link.');
    if ($ok === false || $status < 200 || $status >= 300 || $body === '') {
        throw new RuntimeException('Could not download the notification.' . ($error !== '' ? ' ' . $error : ''));
    }
    if (strlen($body) >= $limit) throw new RuntimeException('Notification is larger than 20 MB.');
    return [$body, $type, $headers];
}

function npNormalizeText(string $text): string
{
    $text = str_replace(["\r\n", "\r", "\xC2\xA0"], ["\n", "\n", ' '], $text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/[\t ]+/u', ' ', $text) ?? $text;
    $text = preg_replace('/ *\n */u', "\n", $text) ?? $text;
    $text = preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text;
    return trim($text);
}

function npHtmlToTextAndLinks(string $html, string $sourceUrl): array
{
    $links = [];
    $text = '';
    if (class_exists('DOMDocument')) {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        foreach ($dom->getElementsByTagName('script') as $node) $node->parentNode?->removeChild($node);
        foreach ($dom->getElementsByTagName('style') as $node) $node->parentNode?->removeChild($node);
        foreach ($dom->getElementsByTagName('a') as $anchor) {
            $href = trim((string) $anchor->getAttribute('href'));
            $label = trim((string) $anchor->textContent);
            if ($href === '') continue;
            if (str_starts_with($href, '//')) $href = 'https:' . $href;
            if (str_starts_with($href, '/')) {
                $parts = parse_url($sourceUrl);
                $href = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . $href;
            }
            if (filter_var($href, FILTER_VALIDATE_URL)) $links[] = ['label' => $label, 'url' => $href];
        }
        foreach (['br','p','div','li','tr','h1','h2','h3','h4','h5','h6'] as $tag) {
            foreach ($dom->getElementsByTagName($tag) as $node) $node->appendChild($dom->createTextNode("\n"));
        }
        $text = (string) $dom->textContent;
    } else {
        $text = strip_tags(str_ireplace(['<br>', '<br/>', '<br />', '</p>', '</div>', '</li>', '</tr>'], "\n", $html));
    }
    return [npNormalizeText($text), $links];
}

function npExtractPdfText(string $pdf): string
{
    $tmpPdf = tempnam(sys_get_temp_dir(), 'nn_pdf_');
    $tmpTxt = tempnam(sys_get_temp_dir(), 'nn_txt_');
    if ($tmpPdf === false || $tmpTxt === false) throw new RuntimeException('Could not create a temporary file.');
    file_put_contents($tmpPdf, $pdf);

    try {
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
            if (class_exists('Smalot\\PdfParser\\Parser')) {
                $parser = new Smalot\PdfParser\Parser();
                $text = $parser->parseFile($tmpPdf)->getText();
                if (trim($text) !== '') return npNormalizeText($text);
            }
        }
        if (function_exists('shell_exec')) {
            @shell_exec('pdftotext -layout ' . escapeshellarg($tmpPdf) . ' ' . escapeshellarg($tmpTxt) . ' 2>&1');
            if (is_file($tmpTxt)) {
                $text = (string) file_get_contents($tmpTxt);
                if (trim($text) !== '') return npNormalizeText($text);
            }
        }
    } finally {
        @unlink($tmpPdf);
        @unlink($tmpTxt);
    }
    throw new RuntimeException('Server-side PDF extraction is unavailable. Upload the PDF from this page to use the browser PDF reader.');
}

function npLines(string $text): array
{
    $lines = preg_split('/\n+/u', $text) ?: [];
    $clean = [];
    foreach ($lines as $line) {
        $line = trim(preg_replace('/\s+/u', ' ', $line) ?? $line, " \t\n\r\0\x0B-|•●▪");
        if ($line !== '' && strlen($line) <= 600) $clean[] = $line;
    }
    return array_values(array_unique($clean));
}

function npKeywordLines(array $lines, array $keywords, int $before = 0, int $after = 1, int $limit = 16): array
{
    $found = [];
    foreach ($lines as $i => $line) {
        $lower = strtolower($line);
        $match = false;
        foreach ($keywords as $keyword) {
            if (str_contains($lower, strtolower($keyword))) { $match = true; break; }
        }
        if (!$match) continue;
        for ($j = max(0, $i - $before); $j <= min(count($lines) - 1, $i + $after); $j++) {
            if (!in_array($lines[$j], $found, true)) $found[] = $lines[$j];
            if (count($found) >= $limit) break 2;
        }
    }
    return $found;
}

function npFirstMatch(array $lines, array $patterns): string
{
    foreach ($lines as $line) {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $line, $m)) return trim((string) ($m[1] ?? $m[0]));
        }
    }
    return '';
}

function npFindTitle(array $lines): string
{
    $candidates = array_slice($lines, 0, 80);
    foreach ($candidates as $line) {
        if (strlen($line) < 12 || strlen($line) > 190) continue;
        if (preg_match('/\b(recruitment|vacancy|notification|advertisement|online form|engagement|appointment|bharti)\b/i', $line)) return $line;
        if (str_contains(strtolower($line), 'applications are invited')) return $line;
    }
    foreach ($candidates as $line) {
        if (strlen($line) >= 18 && strlen($line) <= 150 && preg_match('/[A-Za-z]/', $line)) return $line;
    }
    return '';
}

function npFindDepartment(array $lines): string
{
    $keywords = ['ministry','department','commission','board','corporation','university','railway','bank','authority','court','police','army','navy','government of'];
    foreach (array_slice($lines, 0, 60) as $line) {
        if (strlen($line) < 5 || strlen($line) > 160) continue;
        $lower = strtolower($line);
        foreach ($keywords as $keyword) if (str_contains($lower, $keyword)) return $line;
    }
    return '';
}

function npClassifyLinks(array $links, string $sourceUrl): array
{
    $result = ['notification_link' => $sourceUrl, 'official_website' => '', 'apply_link' => ''];
    if ($sourceUrl !== '' && filter_var($sourceUrl, FILTER_VALIDATE_URL)) {
        $parts = parse_url($sourceUrl);
        $result['official_website'] = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '');
    }
    foreach ($links as $link) {
        $label = strtolower((string) ($link['label'] ?? ''));
        $url = (string) ($link['url'] ?? '');
        if ($result['apply_link'] === '' && preg_match('/apply|registration|online form|candidate login/', $label)) $result['apply_link'] = $url;
        if (preg_match('/notification|advertisement|detailed notice|download pdf/', $label)) $result['notification_link'] = $url;
    }
    return $result;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') npReply(405, ['success' => false, 'message' => 'POST required.']);
$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) npReply(400, ['success' => false, 'message' => 'Invalid request.']);

$url = trim((string) ($input['url'] ?? ''));
$providedText = trim((string) ($input['extracted_text'] ?? ''));
$sourceName = trim((string) ($input['source_name'] ?? ''));

if ($providedText === '' && !npPublicHttpsUrl($url)) {
    npReply(422, ['success' => false, 'message' => 'Use a public HTTPS notification URL or upload a readable PDF.']);
}
if ($providedText !== '' && strlen($providedText) > 2_000_000) {
    npReply(413, ['success' => false, 'message' => 'Extracted PDF text is too large. Use a PDF under 20 MB.']);
}

try {
    $links = [];
    $parserMode = 'free-rule-parser';
    if ($providedText !== '') {
        $text = npNormalizeText($providedText);
        $parserMode = 'browser-pdfjs-rule-parser';
    } else {
        [$document, $contentType] = npDownload($url);
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        $isPdf = str_contains($contentType, 'application/pdf') || str_ends_with($path, '.pdf');
        if ($isPdf) {
            $text = npExtractPdfText($document);
            $parserMode = 'server-pdf-rule-parser';
        } else {
            [$text, $links] = npHtmlToTextAndLinks($document, $url);
        }
    }

    $lines = npLines($text);
    if (count($lines) < 5) {
        throw new RuntimeException('Not enough readable text was found. This may be a scanned/image-only PDF.');
    }

    $dates = npKeywordLines($lines, ['last date','closing date','application begin','start date','exam date','fee payment','correction','admit card'], 0, 1, 18);
    $fees = npKeywordLines($lines, ['application fee','examination fee','processing fee','general/obc','sc/st','fee payable'], 0, 2, 16);
    $age = npKeywordLines($lines, ['age limit','minimum age','maximum age','age relaxation','upper age'], 0, 2, 18);
    $eligibility = npKeywordLines($lines, ['qualification','educational qualification','eligibility','degree','diploma','class 10','class 12','graduation'], 0, 2, 18);
    $howTo = npKeywordLines($lines, ['how to apply','mode of application','apply online','application process','steps to apply'], 0, 3, 18);
    $selection = npKeywordLines($lines, ['selection process','selection procedure','written examination','interview','skill test','merit list'], 0, 2, 14);
    $instructions = npKeywordLines($lines, ['important instruction','documents required','candidates are advised','before applying'], 0, 2, 12);

    $linksFound = npClassifyLinks($links, $url);
    $title = npFindTitle($lines);
    $department = npFindDepartment($lines);
    $vacancies = npFirstMatch($lines, [
        '/(?:total\s+(?:posts?|vacancies)|number\s+of\s+vacancies)\s*[:\-]?\s*(\d{1,7})/i',
        '/(\d{1,7})\s+(?:posts?|vacancies)/i',
    ]);
    $startDate = npFirstMatch($dates, ['/application\s+(?:begin|start)[^0-9]*(\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})/i']);
    $lastDate = npFirstMatch($dates, ['/(?:last|closing)\s+date[^0-9]*(\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})/i']);
    $examDate = npFirstMatch($dates, ['/exam(?:ination)?\s+date[^0-9]*(\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})/i']);

    $fields = [
        'title' => $title,
        'department' => $department,
        'short_info' => trim(($department !== '' ? $department . ' has released ' : '') . ($title !== '' ? $title . '. ' : '') . 'Candidates should verify all details from the official notification before applying.'),
        'qualification' => implode("\n", $eligibility),
        'vacancies' => $vacancies,
        'location' => '',
        'salary' => implode("\n", npKeywordLines($lines, ['pay scale','salary','remuneration','level in pay matrix'], 0, 1, 8)),
        'important_dates_content' => implode("\n", $dates),
        'application_fee' => implode("\n", $fees),
        'age_limit' => implode("\n", array_values(array_unique(array_merge($age, $eligibility)))),
        'how_to_apply' => implode("\n", $howTo),
        'selection_process' => implode("\n", $selection),
        'important_instructions' => implode("\n", $instructions),
        'start_date' => $startDate,
        'last_date' => $lastDate,
        'exam_date' => $examDate,
        'official_website' => $linksFound['official_website'],
        'apply_link' => $linksFound['apply_link'],
        'notification_link' => $linksFound['notification_link'],
        'vacancy_rows' => [],
    ];

    $filled = 0;
    foreach ($fields as $key => $value) if ($key !== 'vacancy_rows' && trim((string) $value) !== '') $filled++;
    $confidence = min(100, 20 + ($filled * 6));

    npReply(200, [
        'success' => true,
        'fields' => $fields,
        'parser' => $parserMode,
        'source_name' => $sourceName,
        'confidence' => $confidence,
        'message' => 'Free extraction completed. Review every field before publishing.',
    ]);
} catch (Throwable $e) {
    error_log('Free notification import failed: ' . $e->getMessage());
    npReply(500, ['success' => false, 'message' => $e->getMessage()]);
}
