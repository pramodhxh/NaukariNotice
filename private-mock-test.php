<?php
require_once __DIR__ . '/includes/config.php';

$examMode = 'private';
$examSlug = trim((string)($_GET['slug'] ?? ''));

$requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
if ($examSlug !== ''
    && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && preg_match('~/private-mock-test\.php$~i', $requestPath)
    && !headers_sent()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/private-test/' . rawurlencode($examSlug), true, 301);
    exit;
}

ob_start();
require __DIR__ . '/includes/mock-exam-engine.php';
$examHtml = ob_get_clean();

$premiumMeta = null;
if (!empty($examResultData) && !empty($examRecord)) {
    $subjectMap = [];
    foreach (($examResultData['review'] ?? []) as $item) {
        $question = $item['question'] ?? [];
        $subject = trim((string)($question['subject'] ?? ''));
        if ($subject === '') $subject = trim((string)($question['topic'] ?? ''));
        if ($subject === '') $subject = 'General';

        if (!isset($subjectMap[$subject])) {
            $subjectMap[$subject] = [
                'subject' => $subject,
                'total' => 0,
                'correct' => 0,
                'incorrect' => 0,
                'blank' => 0,
                'score' => 0.0,
                'maximum' => 0.0,
            ];
        }

        $marks = ($question['marks'] ?? null) !== null
            ? (float)$question['marks']
            : (float)($examRecord['marks_per_correct'] ?? 0);
        $subjectMap[$subject]['total']++;
        $subjectMap[$subject]['maximum'] += $marks;
        $subjectMap[$subject]['score'] += (float)($item['awarded'] ?? 0);

        if (empty($item['chosen'])) $subjectMap[$subject]['blank']++;
        elseif (!empty($item['correct'])) $subjectMap[$subject]['correct']++;
        else $subjectMap[$subject]['incorrect']++;
    }

    $subjects = [];
    foreach ($subjectMap as $summary) {
        $summary['accuracy'] = $summary['total'] > 0
            ? ($summary['correct'] / $summary['total']) * 100
            : 0.0;
        $subjects[] = $summary;
    }

    $strengths = $subjects;
    usort($strengths, static fn(array $a, array $b): int => $b['accuracy'] <=> $a['accuracy']);
    $strengths = array_slice($strengths, 0, 3);

    $improvements = $subjects;
    usort($improvements, static fn(array $a, array $b): int => $a['accuracy'] <=> $b['accuracy']);
    $improvements = array_slice($improvements, 0, 3);

    $totalAttempts = 1;
    $rank = 1;
    $percentile = 100.0;
    try {
        $percentageValue = (float)$examResultData['percentage'];
        $testId = (int)$examRecord['id'];
        $rankStmt = $conn->prepare("SELECT COUNT(*) AS total_attempts, SUM(CASE WHEN percentage > ? THEN 1 ELSE 0 END) AS better_attempts FROM mock_test_attempts WHERE test_id=? AND status='submitted'");
        $rankStmt->bind_param('di', $percentageValue, $testId);
        $rankStmt->execute();
        $rankRow = $rankStmt->get_result()->fetch_assoc() ?: [];
        $totalAttempts = max(1, (int)($rankRow['total_attempts'] ?? 1));
        $rank = max(1, (int)($rankRow['better_attempts'] ?? 0) + 1);
        $percentile = (($totalAttempts - $rank + 1) / $totalAttempts) * 100;
    } catch (Throwable $ignored) {
        $totalAttempts = 1;
        $rank = 1;
        $percentile = 100.0;
    }

    $percentage = (float)$examResultData['percentage'];
    if ($percentage >= 90) $performanceBand = 'OUTSTANDING';
    elseif ($percentage >= 75) $performanceBand = 'EXCELLENT';
    elseif ($percentage >= 60) $performanceBand = 'VERY GOOD';
    elseif ($percentage >= 40) $performanceBand = 'GOOD';
    else $performanceBand = 'NEEDS PRACTICE';

    $totalAnswered = (int)$examResultData['correct'] + (int)$examResultData['wrong'];
    $accuracy = $totalAnswered > 0
        ? ((int)$examResultData['correct'] / $totalAnswered) * 100
        : 0.0;
    $timeTaken = max(0, (int)$examResultData['timeTaken']);
    $studentId = (int)($examStudent['id'] ?? 0);
    $attemptId = (int)($examResultData['attemptId'] ?? 0);
    $studentCode = $studentId > 0
        ? 'STU-' . str_pad((string)$studentId, 6, '0', STR_PAD_LEFT)
        : 'ATT-' . str_pad((string)$attemptId, 6, '0', STR_PAD_LEFT);
    $passed = $percentage >= (float)($examRecord['passing_percentage'] ?? 0);

    $examNote = $passed
        ? 'Strong performance. Continue practising to maintain consistency and improve speed.'
        : 'Regular practice is recommended. Review incorrect answers and focus on lower-accuracy subjects.';

    $premiumMeta = [
        'institute' => trim((string)($examRecord['institute_name'] ?? '')) ?: 'Institute',
        'title' => (string)($examRecord['title'] ?? 'Private Mock Test'),
        'candidate' => trim((string)($examStudent['name'] ?? '')) ?: 'Student',
        'studentCode' => $studentCode,
        'className' => (string)($examStudent['class_name'] ?? ''),
        'mobile' => (string)($examStudent['mobile'] ?? ''),
        'email' => (string)($examStudent['email'] ?? ''),
        'questions' => count($examResultData['review'] ?? []),
        'durationMinutes' => (int)($examRecord['duration_minutes'] ?? 0),
        'testDate' => date('d F Y'),
        'score' => (float)$examResultData['score'],
        'maximumScore' => (float)$examResultData['maximumScore'],
        'percentage' => $percentage,
        'correct' => (int)$examResultData['correct'],
        'wrong' => (int)$examResultData['wrong'],
        'blank' => (int)$examResultData['blank'],
        'accuracy' => $accuracy,
        'timeDisplay' => gmdate($timeTaken >= 3600 ? 'H:i:s' : 'i:s', $timeTaken),
        'rank' => $rank,
        'totalAttempts' => $totalAttempts,
        'percentile' => max(0, min(100, $percentile)),
        'performanceBand' => $performanceBand,
        'passed' => $passed,
        'reference' => (string)$examReference,
        'subjects' => $subjects,
        'strengths' => $strengths,
        'improvements' => $improvements,
        'examNote' => $examNote,
    ];
}

$premiumMetaJson = json_encode(
    $premiumMeta,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);

$privateAssetVersion = '20260726-print-v3';
$versionedAsset = static function (string $path) use ($privateAssetVersion): string {
    $url = assetUrl($path);
    return $url . (str_contains($url, '?') ? '&' : '?') . 'v=' . rawurlencode($privateAssetVersion);
};

$privateAssets = '<link rel="stylesheet" href="'
    . htmlspecialchars($versionedAsset('css/private-premium-marksheet.css'), ENT_QUOTES, 'UTF-8')
    . '"><link rel="stylesheet" media="print" href="'
    . htmlspecialchars($versionedAsset('css/private-premium-marksheet-print.css'), ENT_QUOTES, 'UTF-8')
    . '"><script id="privatePremiumMarksheetData" type="application/json">'
    . ($premiumMetaJson ?: 'null')
    . '</script><script defer src="'
    . htmlspecialchars($versionedAsset('js/private-premium-marksheet.js'), ENT_QUOTES, 'UTF-8')
    . '"></script><script defer src="'
    . htmlspecialchars($versionedAsset('js/isolated-mock-exam.js'), ENT_QUOTES, 'UTF-8')
    . '"></script>';

if (stripos($examHtml, '</body>') !== false) {
    $examHtml = preg_replace_callback(
        '/<\/body>/i',
        static fn(): string => $privateAssets . '</body>',
        $examHtml,
        1
    );
} else {
    $examHtml .= $privateAssets;
}

echo $examHtml;
?>
