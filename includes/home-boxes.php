<?php
include_once __DIR__ . '/db.php';
require_once __DIR__ . '/url-helper.php';

$sections = [
    [
        'title'     => 'Latest Job',
        'table'     => 'jobs',
        'show_more' => 'jobs.php',
    ],
    [
        'title'     => 'Result',
        'table'     => 'results',
        'show_more' => 'results.php',
    ],
    [
        'title'     => 'Admit Card',
        'table'     => 'admit_cards',
        'show_more' => 'admit-card.php',
    ],
    [
        'title'     => 'Answer Key',
        'table'     => 'answer_keys',
        'show_more' => 'answer-keys.php',
    ],
    [
        'title'     => 'Syllabus',
        'table'     => 'syllabus',
        'show_more' => 'syllabus.php',
    ],
    [
        'title'     => 'Admissions',
        'table'     => 'admissions',
        'show_more' => 'admissions.php',
    ],
    [
        'title'     => 'Scholarships',
        'table'     => 'scholarships',
        'show_more' => 'scholarships.php',
    ],
    [
        'title'     => 'Government Schemes',
        'table'     => 'schemes',
        'show_more' => 'schemes.php',
    ],
    [
        'title'     => 'Important Links',
        'table'     => 'important_links',
        'show_more' => 'important-links.php',
    ],
];

/**
 * Escape output safely for HTML.
 */
function homeBoxEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Return the SQL query for a homepage box.
 */
function homeBoxQuery(string $table): string
{
    switch ($table) {
        case 'admit_cards':
            return "
                (
                    SELECT
                        id,
                        title,
                        NULL AS slug,
                        'manual' AS source_type
                    FROM admit_cards
                )

                UNION ALL

                (
                    SELECT
                        id,
                        COALESCE(NULLIF(admit_card_title, ''), title) AS title,
                        slug,
                        'job' AS source_type
                    FROM jobs
                    WHERE admit_card_link IS NOT NULL
                      AND admit_card_link != ''
                )

                ORDER BY id DESC
                LIMIT 10
            ";

        case 'syllabus':
            return "
                (
                    SELECT
                        id,
                        title,
                        NULL AS slug,
                        'manual' AS source_type
                    FROM syllabus
                )

                UNION ALL

                (
                    SELECT
                        id,
                        COALESCE(NULLIF(syllabus_title, ''), title) AS title,
                        slug,
                        'job' AS source_type
                    FROM jobs
                    WHERE
                        (syllabus_link IS NOT NULL AND syllabus_link != '')
                        OR
                        (syllabus_pdf IS NOT NULL AND syllabus_pdf != '')
                )

                ORDER BY id DESC
                LIMIT 10
            ";

        case 'answer_keys':
            return "
                (
                    SELECT
                        id,
                        title,
                        NULL AS slug,
                        'manual' AS source_type
                    FROM answer_keys
                )

                UNION ALL

                (
                    SELECT
                        id,
                        COALESCE(NULLIF(answer_key_title, ''), title) AS title,
                        slug,
                        'job' AS source_type
                    FROM jobs
                    WHERE
                        (answer_key_link IS NOT NULL AND answer_key_link != '')
                        OR
                        (answer_key_pdf IS NOT NULL AND answer_key_pdf != '')
                )

                ORDER BY id DESC
                LIMIT 10
            ";

        case 'important_links':
            return "
                SELECT
                    title,
                    link_url
                FROM important_links
                WHERE status = 1
                ORDER BY id DESC
                LIMIT 10
            ";

        case 'jobs':
            return "
                SELECT
                    id,
                    title,
                    slug
                FROM jobs
                ORDER BY id DESC
                LIMIT 10
            ";

        default:
            return "
                SELECT
                    id,
                    title
                FROM {$table}
                ORDER BY id DESC
                LIMIT 10
            ";
    }
}

/**
 * Build the public URL for a homepage box item.
 */
function homeBoxItemUrl(array $section, array $row): array
{
    $table  = $section['table'];
    $target = '';

    switch ($table) {
        case 'jobs':
            $url = jobPublicUrl($row, 'jobs');
            break;

        case 'important_links':
            $url = (string) ($row['link_url'] ?? '');
            $target = ' target="_blank" rel="noopener noreferrer"';
            break;

        case 'results':
            $url = 'results.php';
            break;

        case 'admit_cards':
            $url = (($row['source_type'] ?? '') === 'job')
                ? jobPublicUrl($row, 'admit_card')
                : 'admit-card.php';
            break;

        case 'answer_keys':
            $url = (($row['source_type'] ?? '') === 'job')
                ? jobPublicUrl($row, 'answer_key')
                : 'answer-keys.php';
            break;

        case 'syllabus':
            $url = (($row['source_type'] ?? '') === 'job')
                ? jobPublicUrl($row, 'syllabus')
                : 'syllabus.php';
            break;

        case 'admissions':
            $url = 'admissions.php';
            break;

        case 'scholarships':
            $url = 'scholarships.php';
            break;

        case 'schemes':
            $url = 'schemes.php';
            break;

        default:
            $url = $section['show_more'];
            break;
    }

    return [
        'url'    => $url,
        'target' => $target,
    ];
}
?>

<section class="home-boxes-section">
    <div class="container">
        <div class="row g-3">

            <?php foreach ($sections as $section): ?>
                <?php
                $query  = homeBoxQuery($section['table']);
                $result = $conn->query($query);
                ?>

                <div class="col-lg-4 col-md-6">
                    <div class="home-update-box">

                        <div class="home-update-box-title">
                            <?php echo homeBoxEscape($section['title']); ?>
                        </div>

                        <ul class="home-update-list">

                            <?php if ($result && $result->num_rows > 0): ?>

                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <?php
                                    $linkData = homeBoxItemUrl($section, $row);
                                    $url      = $linkData['url'];
                                    $target   = $linkData['target'];
                                    $title    = (string) ($row['title'] ?? '');
                                    $linkId   = md5($url . $title);
                                    ?>

                                    <li class="home-update-item">
                                        <span class="home-update-bullet" aria-hidden="true">&bull;</span>

                                        <a
                                            href="<?php echo homeBoxEscape($url); ?>"
                                            <?php echo $target; ?>
                                            class="box-link home-update-link"
                                            data-link-id="<?php echo homeBoxEscape($linkId); ?>"
                                        >
                                            <?php echo homeBoxEscape($title); ?>
                                        </a>
                                    </li>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <li class="home-update-empty">
                                    No updates available
                                </li>

                            <?php endif; ?>

                        </ul>

                        <div class="home-update-box-footer">
                            <a
                                href="<?php echo homeBoxEscape($section['show_more']); ?>"
                                class="home-update-view-more"
                            >
                                View More »
                            </a>
                        </div>

                    </div>
                </div>

            <?php endforeach; ?>

        </div>
    </div>
</section>
