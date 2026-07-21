<?php
declare(strict_types=1);

include '../../includes/auth.php';
include '../../includes/db.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function aiJsonResponse(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function aiConfigValue(string $constant, string $environment = ''): string
{
    if (defined($constant)) return trim((string) constant($constant));
    $name = $environment !== '' ? $environment : $constant;
    $value = getenv($name);
    return $value === false ? '' : trim((string) $value);
}

function aiIsPublicIp(string $ip): bool
{
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

function aiValidatePublicUrl(string $url): array
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) return [false, 'Enter a valid URL.'];
    $parts = parse_url($url);
    if (($parts['scheme'] ?? '') !== 'https') return [false, 'Only HTTPS notification URLs are allowed.'];
    $host = strtolower((string) ($parts['host'] ?? ''));
    if ($host === '' || $host === 'localhost') return [false, 'Invalid notification host.'];

    $ips = gethostbynamel($host) ?: [];
    if ($ips === []) return [false, 'The notification host could not be resolved.'];
    foreach ($ips as $ip) {
        if (!aiIsPublicIp($ip)) return [false, 'Private or local network URLs are not allowed.'];
    }
    return [true, ''];
}

function aiDownloadNotification(string $url): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL is required for notification import.');
    }

    $body = '';
    $maxBytes = 20 * 1024 * 1024;
    $contentType = '';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 4,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 35,
        CURLOPT_USERAGENT => 'NaukariNotice-Notification-Importer/1.0',
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_HEADER => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body, $maxBytes): int {
            if (strlen($body) + strlen($chunk) > $maxBytes) return 0;
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    $ok = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $contentType = strtolower(trim((string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE)));
    $error = curl_error($ch);
    $finalUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);

    if ($ok === false || $status < 200 || $status >= 300 || $body === '') {
        throw new RuntimeException('Could not download the notification.' . ($error !== '' ? ' ' . $error : ''));
    }
    if (strlen($body) >= $maxBytes) throw new RuntimeException('Notification file is larger than 20 MB.');

    return [$body, $contentType, $finalUrl !== '' ? $finalUrl : $url];
}

function aiExtractOutputText(array $response): string
{
    if (isset($response['output_text']) && is_string($response['output_text'])) return trim($response['output_text']);
    foreach (($response['output'] ?? []) as $item) {
        foreach (($item['content'] ?? []) as $content) {
            if (($content['type'] ?? '') === 'output_text' && isset($content['text'])) return trim((string) $content['text']);
        }
    }
    return '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') aiJsonResponse(405, ['success' => false, 'message' => 'POST required.']);
$raw = file_get_contents('php://input');
$input = json_decode((string) $raw, true);
if (!is_array($input)) aiJsonResponse(400, ['success' => false, 'message' => 'Invalid request.']);

$url = trim((string) ($input['url'] ?? ''));
$jobType = (($input['job_type'] ?? 'government') === 'private') ? 'private' : 'government';
[$valid, $validationMessage] = aiValidatePublicUrl($url);
if (!$valid) aiJsonResponse(422, ['success' => false, 'message' => $validationMessage]);

$apiKey = aiConfigValue('OPENAI_API_KEY');
$model = aiConfigValue('OPENAI_JOB_IMPORT_MODEL');
if ($model === '') $model = 'gpt-5-mini';
if ($apiKey === '') {
    aiJsonResponse(503, [
        'success' => false,
        'message' => 'AI import is installed but OPENAI_API_KEY is not configured on the server.'
    ]);
}

try {
    [$document, $contentType, $finalUrl] = aiDownloadNotification($url);
    $isPdf = str_contains($contentType, 'application/pdf') || str_ends_with(strtolower((string) parse_url($finalUrl, PHP_URL_PATH)), '.pdf');

    $instruction = 'Extract recruitment information only from the supplied official notification. Do not guess. Use empty strings or empty arrays when a fact is absent. Dates should be concise and preserve the official wording. Build important_dates_content, application_fee, age_limit, how_to_apply and selection_process as newline-separated portal-ready text. The vacancy_rows array should contain simple columns suitable for a vacancy table. Source job type: ' . $jobType . '. Source URL: ' . $finalUrl;

    $content = [
        ['type' => 'input_text', 'text' => $instruction],
    ];
    if ($isPdf) {
        $content[] = [
            'type' => 'input_file',
            'filename' => basename((string) parse_url($finalUrl, PHP_URL_PATH)) ?: 'notification.pdf',
            'file_data' => 'data:application/pdf;base64,' . base64_encode($document),
        ];
    } else {
        $text = html_entity_decode(strip_tags($document), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\t ]+/u', ' ', $text);
        $text = preg_replace('/\n{3,}/u', "\n\n", (string) $text);
        $content[] = ['type' => 'input_text', 'text' => mb_substr(trim((string) $text), 0, 120000, 'UTF-8')];
    }

    $stringFields = [
        'title','department','short_info','qualification','vacancies','location','salary','important_dates_content',
        'application_fee','age_limit','how_to_apply','selection_process','important_instructions','start_date','last_date',
        'exam_date','official_website','apply_link','notification_link'
    ];
    $properties = [];
    foreach ($stringFields as $field) $properties[$field] = ['type' => 'string'];
    $properties['vacancy_rows'] = [
        'type' => 'array',
        'items' => [
            'type' => 'object',
            'properties' => [
                'post_name' => ['type' => 'string'],
                'total' => ['type' => 'string'],
                'category' => ['type' => 'string'],
                'eligibility' => ['type' => 'string'],
            ],
            'required' => ['post_name','total','category','eligibility'],
            'additionalProperties' => false,
        ],
    ];

    $payload = [
        'model' => $model,
        'input' => [[
            'role' => 'user',
            'content' => $content,
        ]],
        'text' => [
            'format' => [
                'type' => 'json_schema',
                'name' => 'job_notification_import',
                'strict' => true,
                'schema' => [
                    'type' => 'object',
                    'properties' => $properties,
                    'required' => array_keys($properties),
                    'additionalProperties' => false,
                ],
            ],
        ],
    ];

    $ch = curl_init('https://api.openai.com/v1/responses');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 120,
    ]);
    $apiBody = curl_exec($ch);
    $apiStatus = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $apiError = curl_error($ch);
    curl_close($ch);

    $apiResponse = json_decode((string) $apiBody, true);
    if ($apiStatus < 200 || $apiStatus >= 300 || !is_array($apiResponse)) {
        $message = is_array($apiResponse) ? (string) ($apiResponse['error']['message'] ?? '') : '';
        throw new RuntimeException($message !== '' ? $message : ('AI service request failed. ' . $apiError));
    }

    $outputText = aiExtractOutputText($apiResponse);
    $fields = json_decode($outputText, true);
    if (!is_array($fields)) throw new RuntimeException('AI returned an unreadable extraction result.');

    $fields['notification_link'] = $url;
    if (trim((string) ($fields['official_website'] ?? '')) === '') {
        $parts = parse_url($url);
        $fields['official_website'] = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '');
    }

    aiJsonResponse(200, ['success' => true, 'fields' => $fields, 'model' => $model]);
} catch (Throwable $e) {
    error_log('AI notification import failed: ' . $e->getMessage());
    aiJsonResponse(500, ['success' => false, 'message' => $e->getMessage()]);
}
