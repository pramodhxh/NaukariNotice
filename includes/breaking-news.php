<?php
include_once __DIR__ . '/db.php';

$newsResult = $conn->query("
    SELECT news, news_link
    FROM breaking_news
    WHERE status = 1
    ORDER BY sort_order ASC, id DESC
    LIMIT 6
");
?>

<style>
.nn-marquee-strip{overflow:hidden;background:#fff;border-top:1px solid #eadde2;border-bottom:1px solid #eadde2;box-shadow:0 2px 7px rgba(80,0,30,.05)}
.nn-marquee-track{display:flex;width:max-content;align-items:center;gap:28px;padding:7px 0;white-space:nowrap;animation:nnMarqueeMove 28s linear infinite}.nn-marquee-strip:hover .nn-marquee-track{animation-play-state:paused}.nn-marquee-item{display:inline-flex;align-items:center;gap:7px;flex:0 0 auto}.nn-marquee-dot{width:6px;height:6px;flex:0 0 6px;border-radius:50%;background:#e00000;animation:nnDotBlink 1s infinite}.nn-marquee-link,.nn-marquee-text{color:#171717;font-family:inherit;font-size:11px;font-weight:500;line-height:1.2;text-decoration:none}.nn-marquee-link:hover,.nn-marquee-link:focus{color:#a0003d;text-decoration:underline}@keyframes nnMarqueeMove{from{transform:translateX(100vw)}to{transform:translateX(-100%)}}@keyframes nnDotBlink{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.25;transform:scale(.7)}}
@media(max-width:767px){.nn-marquee-track{gap:20px;padding:5px 0;animation-duration:24s}.nn-marquee-item{gap:5px}.nn-marquee-link,.nn-marquee-text{font-size:9px;font-weight:400}.nn-marquee-dot{width:5px;height:5px;flex-basis:5px}}
@media(prefers-reduced-motion:reduce){.nn-marquee-track{animation:none;overflow-x:auto}.nn-marquee-dot{animation:none}}
</style>

<div class="nn-marquee-strip" aria-label="Latest updates"><div class="nn-marquee-track">
<?php if ($newsResult && $newsResult->num_rows > 0): while ($row = $newsResult->fetch_assoc()):
    $newsText = trim((string) ($row['news'] ?? ''));
    $newsLink = trim((string) ($row['news_link'] ?? ''));
    if ($newsText === '') continue;
?>
<div class="nn-marquee-item"><span class="nn-marquee-dot" aria-hidden="true"></span>
<?php if ($newsLink !== ''): ?><a href="<?php echo htmlspecialchars($newsLink, ENT_QUOTES, 'UTF-8'); ?>" class="nn-marquee-link" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars($newsText, ENT_QUOTES, 'UTF-8'); ?></a>
<?php else: ?><span class="nn-marquee-text"><?php echo htmlspecialchars($newsText, ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
</div>
<?php endwhile; endif; ?>
</div></div>

<?php
/*
 * Add concise, original guidance to core archive pages so they provide useful
 * context beyond a list of links. Detail pages and unrelated pages are left
 * untouched. Facts specific to an exam/recruitment still belong on its detail
 * page and should be checked against the issuing authority.
 */
$nnGuidePage = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
$nnQualityGuides = [
    'results.php' => [
        'title' => 'How to Check Government Exam Results Safely',
        'intro' => 'Use this page to find recently published government exam results, merit lists and scorecard updates. Open the relevant result entry first, then use the official result or recruiting-authority link provided on its detail page.',
        'cards' => [
            ['title' => 'Result vs. Scorecard', 'text' => 'A result or merit list confirms qualification status, while a scorecard may show marks, section scores or normalized scores. Availability depends on the recruiting authority.'],
            ['title' => 'Verify Your Details', 'text' => 'Match your roll number, registration number, name and category carefully. If the authority provides a downloadable PDF, save a copy for future stages.'],
            ['title' => 'After Qualification', 'text' => 'Check the official notice for the next stage such as document verification, skill test, interview, medical examination or joining instructions.']
        ],
        'note' => 'Naukari Notice does not declare examination results. Final status, cut-off and further instructions are determined only by the concerned official authority.'
    ],
    'admit-card.php' => [
        'title' => 'Before Downloading an Admit Card',
        'intro' => 'Admit cards and hall tickets contain exam-specific instructions that can change between recruitments. Use the listed update to reach the relevant detail page and confirm the download from the recruiting authority.',
        'cards' => [
            ['title' => 'Check Exam Details', 'text' => 'Verify your name, roll number, exam date, reporting time, shift, centre address and any instructions printed on the admit card.'],
            ['title' => 'Carry Required Documents', 'text' => 'Read the official instructions for permitted photo ID, photographs, declarations or other documents. Requirements differ by examination.'],
            ['title' => 'Report a Discrepancy', 'text' => 'If personal details or the examination centre appear incorrect, use the helpdesk or contact method published by the official recruiting authority.']
        ],
        'note' => 'Always follow the instructions printed on your official admit card and recruitment notice; portal summaries cannot override them.'
    ],
    'answer-keys.php' => [
        'title' => 'How to Use an Official Answer Key',
        'intro' => 'Answer keys help candidates compare responses and, where permitted, challenge a provisional answer. The objection process, fee and deadline are set separately by each examination authority.',
        'cards' => [
            ['title' => 'Provisional or Final?', 'text' => 'A provisional key may allow objections. A final key is normally issued after objections are reviewed and is generally used for result preparation.'],
            ['title' => 'Match the Correct Set', 'text' => 'Check the exam date, shift, paper code or question-paper series before comparing answers so that you do not use the wrong key.'],
            ['title' => 'Objection Window', 'text' => 'If objections are allowed, submit them only through the method and within the deadline stated by the authority, with supporting evidence where required.']
        ],
        'note' => 'Treat only the recruiting or examination authority’s released key and objection notice as final for that examination.'
    ],
    'syllabus.php' => [
        'title' => 'Use the Latest Official Exam Syllabus',
        'intro' => 'A syllabus is most useful when read together with the current examination pattern. Select the relevant recruitment below and verify the latest official syllabus or notification before planning preparation.',
        'cards' => [
            ['title' => 'Check the Exam Pattern', 'text' => 'Note the number of papers, sections, marks, duration, language, qualifying rules and negative marking where the official notice specifies them.'],
            ['title' => 'Build Topic Priorities', 'text' => 'Divide the official syllabus into subjects and topics, then give more revision time to weak areas without ignoring high-weight or qualifying sections.'],
            ['title' => 'Watch for Revisions', 'text' => 'Recruiting bodies can revise a syllabus or examination scheme. Prefer the syllabus attached to the current recruitment cycle over older preparation material.']
        ],
        'note' => 'Preparation guides are secondary references; the current official notification or syllabus PDF remains the controlling source.'
    ],
    'admissions.php' => [
        'title' => 'Check Admission Notices Before Applying',
        'intro' => 'Admission rules can differ by institution, course and category. Review the relevant notice for eligibility, application dates, entrance requirements, counselling and document rules before submitting a form.',
        'cards' => [
            ['title' => 'Confirm Eligibility', 'text' => 'Check the required qualification, subjects, minimum marks, age conditions and category rules for the exact course or programme.'],
            ['title' => 'Track Important Dates', 'text' => 'Note registration, correction, entrance-test, result, counselling and fee-payment deadlines from the institution’s official schedule.'],
            ['title' => 'Use Official Portals', 'text' => 'Submit personal information and fees only on the institution or authorised admission portal linked from the verified notice.']
        ],
        'note' => 'Admission, seat allotment and eligibility decisions are made by the concerned institution or counselling authority.'
    ],
    'scholarships.php' => [
        'title' => 'How to Evaluate a Scholarship Notice',
        'intro' => 'Scholarship eligibility may depend on course, institution, category, income, domicile, academic performance or other scheme-specific conditions. Read the complete official guidelines before applying.',
        'cards' => [
            ['title' => 'Check Eligibility First', 'text' => 'Confirm academic, income, domicile, category and institution requirements before collecting documents or starting an application.'],
            ['title' => 'Prepare Documents', 'text' => 'Schemes may ask for identity, bank, income, caste, domicile, marksheets or institution verification. Use only the documents requested by the official scheme.'],
            ['title' => 'Avoid Payment Scams', 'text' => 'Do not send money or sensitive information to unofficial contacts claiming to guarantee a scholarship. Use the official application channel.']
        ],
        'note' => 'Scholarship approval and payment are controlled by the scheme authority; Naukari Notice does not guarantee selection or disbursement.'
    ],
];

if (isset($nnQualityGuides[$nnGuidePage])) {
    $nnGuide = $nnQualityGuides[$nnGuidePage];
    $qualityGuideTitle = $nnGuide['title'];
    $qualityGuideIntro = $nnGuide['intro'];
    $qualityGuideCards = $nnGuide['cards'];
    $qualityGuideNote = $nnGuide['note'];
    include __DIR__ . '/category-quality-guide.php';
    unset($qualityGuideTitle, $qualityGuideIntro, $qualityGuideCards, $qualityGuideNote, $nnGuide);
}
?>
