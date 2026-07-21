<?php
declare(strict_types=1);

include '../../includes/auth.php';
include '../../includes/db.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function aiReply(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function aiSetting(string $name): string
{
    if (defined($name)) return trim((string) constant($name));
    $value = getenv($name);
    return $value === false ? '' : trim((string) $value);
}

function aiPublicHttpsUrl(string $url): bool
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

function aiDownload(string $url): array
{
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL is required.');
    $body = '';
    $limit = 20 * 1024 * 1024;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 35,
        CURLOPT_USERAGENT => 'NaukariNotice-Notification-Importer/1.0',
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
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
    return [$body, $type];
}

function aiOutputText(array $response): string
{
    if (isset($response['output_text']) && is_string($response['output_text'])) return trim($response['output_text']);
    foreach (($response['output'] ?? []) as $item) {
        foreach (($item['content'] ?? []) as $part) {
            if (($part['type'] ?? '') === 'output_text') return trim((string) ($part['text'] ?? ''));
        }
    }
    return '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') aiReply(405, ['success' => false, 'message' => 'POST required.']);
$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) aiReply(400, ['success' => false, 'message' => 'Invalid request.']);

$url = trim((string) ($input['url'] ?? ''));
$jobType = (($input['job_type'] ?? 'government') === 'private') ? 'private' : 'government';
if (!aiPublicHttpsUrl($url)) aiReply(422, ['success' => false, 'message' => 'Use a public HTTPS notification URL.']);

$apiKey = aiSetting('OPENAI_API_KEY');
$model = aiSetting('OPENAI_JOB_IMPORT_MODEL');
if ($model === '') $model = 'gpt-5-mini';
if ($apiKey === '') aiReply(503, ['success' => false, 'message' => 'AI import is installed but OPENAI_API_KEY is not configured on the server.']);

try {
    [$document, $contentType] = aiDownload($url);
    $path = strtolower((string) parse_url($url, PHP_URL_PATH));
    $isPdf = str_contains($contentType, 'application/pdf') || str_ends_with($path, '.pdf');

    $content = [[
        'type' => 'input_text',
        'text' => 'Extract recruitment information only from this official notification. Never guess. Use empty strings or arrays when absent. Prepare newline-separated portal text for dates, fees, age and eligibility, how to apply, selection process and instructions. Source job type: ' . $jobType . '. Source URL: ' . $url,
    ]];

    if ($isPdf) {
        $content[] = [
            'type' => 'input_file',
            'filename' => basename((string) parse_url($url, PHP_URL_PATH)) ?: 'notification.pdf',
            'file_data' => base64_encode($document),
        ];
    } else {
        $text = html_entity_decode(strip_tags($document), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\t ]+/u', ' ', (string) $text);
        $text = preg_replace('/\n{3,}/u', "\n\n", (string) $text);
        $text = trim((string) $text);
        $text = function_exists('mb_substr') ? mb_substr($text, 0, 120000, 'UTF-8') : substr($text, 0, 120000);
        $content[] = ['type' => 'input_text', 'text' => $text];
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
        'input' => [['role' => 'user', 'content' => $content]],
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
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $apiKey, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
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

    $fields = json_decode(aiOutputText($apiResponse), true);
    if (!is_array($fields)) throw new RuntimeException('AI returned an unreadable extraction result.');
    $fields['notification_link'] = $url;
    if (trim((string) ($fields['official_website'] ?? '')) === '') {
        $parts = parse_url($url);
        $fields['official_website'] = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '');
    }

    aiReply(200, ['success' => true, 'fields' => $fields, 'model' => $model]);
} catch (Throwable $e) {
    error_log('AI notification import failed: ' . $e->getMessage());
    aiReply(500, ['success' => false, 'message' => $e->getMessage()]);
}
