<?php
include_once __DIR__ . '/db.php';
require_once __DIR__ . '/url-helper.php';
require_once __DIR__ . '/job-type.php';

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
function homeBoxQuery(string $table, mysqli $conn): string
{
    $published = "j.publication_status='published' AND j.deleted_at IS NULL AND "
        . jobTypeSqlCondition($conn, 'j', 'government');

    switch ($table) {
        case 'jobs':
            return "
                SELECT
                    j.id,
                    j.title,
                    j.slug,
                    j.department,
                    j.location,
                    j.qualification,
                    j.last_date,
                    'job' AS source_type,
                    ho.position AS position_value,
                    j.updated_at AS sort_date
                FROM jobs j
                LEFT JOIN homepage_order ho
                    ON ho.module_key = 'jobs'
                   AND ho.source_type = 'job'
                   AND ho.source_id = j.id
                WHERE {$published}
                ORDER BY
                    CASE WHEN ho.position BETWEEN 1 AND 10 THEN 0 ELSE 1 END,
                    ho.position ASC,
                    j.updated_at DESC,
                    j.id DESC
                LIMIT 10
            ";

        case 'admit_cards':
            return "
                SELECT *
                FROM (
                    SELECT
                        mc.id,
                        CONVERT(mc.title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
                        CONVERT(mc.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci AS slug,
                        CONVERT('cms' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        ho.position AS position_value,
                        COALESCE(mc.updated_at, mc.published_at, mc.created_at) AS sort_date
                    FROM manual_contents mc
                    LEFT JOIN homepage_order ho
                        ON ho.module_key = 'admit_cards'
                       AND ho.source_type = 'cms'
                       AND ho.source_id = mc.id
                    WHERE mc.content_type = 'admit_card'
                      AND mc.publication_status = 'published'

                    UNION ALL

                    SELECT
                        a.id,
                        CONVERT(a.title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
                        NULL AS slug,
                        CONVERT('manual' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        ho.position AS position_value,
                        a.created_at AS sort_date
                    FROM admit_cards a
                    LEFT JOIN homepage_order ho
                        ON ho.module_key = 'admit_cards'
                       AND ho.source_type = 'manual'
                       AND ho.source_id = a.id
                    WHERE NOT EXISTS (
                        SELECT 1
                        FROM manual_contents mc
                        WHERE mc.content_type = 'admit_card'
                          AND mc.legacy_id = a.id
                    )

                    UNION ALL

                    SELECT
                        j.id,
                        CONVERT(
                            COALESCE(NULLIF(j.admit_card_title, ''), j.title)
                            USING utf8mb4
                        ) COLLATE utf8mb4_unicode_ci AS title,
                        CONVERT(j.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci AS slug,
                        CONVERT('job' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        ho.position AS position_value,
                        COALESCE(j.admit_card_updated_at, j.updated_at) AS sort_date
                    FROM jobs j
                    LEFT JOIN homepage_order ho
                        ON ho.module_key = 'admit_cards'
                       AND ho.source_type = 'job'
                       AND ho.source_id = j.id
                    WHERE {$published}
                      AND COALESCE(j.admit_card_link, '') <> ''
                ) ordered_items
                ORDER BY
                    CASE WHEN position_value BETWEEN 1 AND 10 THEN 0 ELSE 1 END,
                    position_value ASC,
                    sort_date DESC,
                    id DESC
                LIMIT 10
            ";

        case 'results':
            return "
                SELECT *
                FROM (
                    SELECT
                        mc.id,
                        CONVERT(mc.title USING utf8mb4)
                            COLLATE utf8mb4_unicode_ci AS title,
                        CONVERT(mc.slug USING utf8mb4)
                            COLLATE utf8mb4_unicode_ci AS slug,
                        CONVERT('cms' USING utf8mb4)
                            COLLATE utf8mb4_unicode_ci AS source_type,
                        ho.position AS position_value,
                        COALESCE(
                            mc.updated_at,
                            mc.published_at,
                            mc.created_at
                        ) AS sort_date
                    FROM manual_contents mc
                    LEFT JOIN homepage_order ho
                        ON ho.module_key = 'results'
                       AND ho.source_type = 'cms'
                       AND ho.source_id = mc.id
                    WHERE mc.content_type = 'result'
                      AND mc.publication_status = 'published'

                    UNION ALL

                    SELECT
                        r.id,
                        CONVERT(r.title USING utf8mb4)
                            COLLATE utf8mb4_unicode_ci AS title,
                        NULL AS slug,
                        CONVERT('manual' USING utf8mb4)
                            COLLATE utf8mb4_unicode_ci AS source_type,
                        ho.position AS position_value,
                        r.created_at AS sort_date
                    FROM results r
                    LEFT JOIN homepage_order ho
                        ON ho.module_key = 'results'
                       AND ho.source_type = 'manual'
                       AND ho.source_id = r.id
                    WHERE NOT EXISTS (
                        SELECT 1
                        FROM manual_contents mc
                        WHERE mc.content_type = 'result'
                          AND mc.legacy_id = r.id
                    )

                    UNION ALL

                    SELECT
                        j.id,
                        CONVERT(
                            COALESCE(
                                NULLIF(j.result_title, ''),
                                CONCAT(j.title, ' Result Declared')
                            )
                            USING utf8mb4
                        ) COLLATE utf8mb4_unicode_ci AS title,
                        CONVERT(j.slug USING utf8mb4)
                            COLLATE utf8mb4_unicode_ci AS slug,
                        CONVERT('job' USING utf8mb4)
                            COLLATE utf8mb4_unicode_ci AS source_type,
                        ho.position AS position_value,
                        COALESCE(
                            j.result_updated_at,
                            j.updated_at
                        ) AS sort_date
                    FROM jobs j
                    LEFT JOIN homepage_order ho
                        ON ho.module_key = 'results'
                       AND ho.source_type = 'job'
                       AND ho.source_id = j.id
                    WHERE {$published}
                      AND (
                            COALESCE(j.result_link_1, '') <> ''
                         OR COALESCE(j.result_link_2, '') <> ''
                         OR COALESCE(j.result_link_3, '') <> ''
                         OR COALESCE(j.result_pdf, '') <> ''
                      )
                ) ordered_items
                ORDER BY
                    CASE WHEN position_value BETWEEN 1 AND 10 THEN 0 ELSE 1 END,
                    position_value ASC,
                    sort_date DESC,
                    id DESC
                LIMIT 10
            ";

        case 'answer_keys':
            return "
                SELECT *
                FROM (
                    SELECT
                        mc.id,
                        CONVERT(mc.title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
                        CONVERT(mc.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci AS slug,
                        CONVERT('cms' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        ho.position AS position_value,
                        COALESCE(mc.updated_at, mc.published_at, mc.created_at) AS sort_date
                    FROM manual_contents mc
                    LEFT JOIN homepage_order ho
                        ON ho.module_key = 'answer_keys'
                       AND ho.source_type = 'cms'
                       AND ho.source_id = mc.id
                    WHERE mc.content_type = 'answer_key'
                      AND mc.publication_status = 'published'

                    UNION ALL

                    SELECT
                        a.id,
                        CONVERT(a.title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
                        NULL AS slug,
                        CONVERT('manual' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        ho.position AS position_value,
                        a.created_at AS sort_date
                    FROM answer_keys a
                    LEFT JOIN homepage_order ho
                        ON ho.module_key = 'answer_keys'
                       AND ho.source_type = 'manual'
                       AND ho.source_id = a.id

                    UNION ALL

                    SELECT
                        j.id,
                        CONVERT(COALESCE(NULLIF(j.answer_key_title, ''), j.title) USING utf8mb4)
                            COLLATE utf8mb4_unicode_ci AS title,
                        CONVERT(j.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci AS slug,
                        CONVERT('job' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        ho.position AS position_value,
                        COALESCE(j.answer_key_updated_at, j.updated_at) AS sort_date
                    FROM jobs j
                    LEFT JOIN homepage_order ho
                        ON ho.module_key = 'answer_keys'
                       AND ho.source_type = 'job'
                       AND ho.source_id = j.id
                    WHERE {$published}
                      AND (
                            COALESCE(j.answer_key_link, '') <> ''
                         OR COALESCE(j.answer_key_pdf, '') <> ''
                      )
                ) ordered_items
                ORDER BY
                    CASE WHEN position_value BETWEEN 1 AND 10 THEN 0 ELSE 1 END,
                    position_value ASC,
                    sort_date DESC,
                    id DESC
                LIMIT 10
            ";

        case 'syllabus':
            return "
                SELECT *
                FROM (
                    SELECT
                        mc.id,
                        CONVERT(mc.title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
                        CONVERT(mc.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci AS slug,
                        CONVERT('cms' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        ho.position AS position_value,
                        COALESCE(mc.updated_at, mc.published_at, mc.created_at) AS sort_date
                    FROM manual_contents mc
                    LEFT JOIN homepage_order ho
                        ON ho.module_key = 'syllabus'
                       AND ho.source_type = 'cms'
                       AND ho.source_id = mc.id
                    WHERE mc.content_type = 'syllabus'
                      AND mc.publication_status = 'published'

                    UNION ALL

                    SELECT
                        s.id,
                        CONVERT(s.title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
                        NULL AS slug,
                        CONVERT('manual' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        ho.position AS position_value,
                        s.created_at AS sort_date
                    FROM syllabus s
                    LEFT JOIN homepage_order ho
                        ON ho.module_key = 'syllabus'
                       AND ho.source_type = 'manual'
                       AND ho.source_id = s.id

                    UNION ALL

                    SELECT
                        j.id,
                        CONVERT(COALESCE(NULLIF(j.syllabus_title, ''), j.title) USING utf8mb4)
                            COLLATE utf8mb4_unicode_ci AS title,
                        CONVERT(j.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci AS slug,
                        CONVERT('job' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        ho.position AS position_value,
                        COALESCE(j.syllabus_updated_at, j.updated_at) AS sort_date
                    FROM jobs j
                    LEFT JOIN homepage_order ho
                        ON ho.module_key = 'syllabus'
                       AND ho.source_type = 'job'
                       AND ho.source_id = j.id
                    WHERE {$published}
                      AND (
                            COALESCE(j.syllabus_link, '') <> ''
                         OR COALESCE(j.syllabus_pdf, '') <> ''
                      )
                ) ordered_items
                ORDER BY
                    CASE WHEN position_value BETWEEN 1 AND 10 THEN 0 ELSE 1 END,
                    position_value ASC,
                    sort_date DESC,
                    id DESC
                LIMIT 10
            ";

        case 'admissions':
            return "
                SELECT *
                FROM (
                    SELECT
                        mc.id,
                        CONVERT(mc.title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
                        CONVERT(mc.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci AS slug,
                        CONVERT('cms' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        COALESCE(mc.updated_at, mc.published_at, mc.created_at) AS sort_date
                    FROM manual_contents mc
                    WHERE mc.content_type = 'admission'
                      AND mc.publication_status = 'published'
                    UNION ALL
                    SELECT
                        a.id,
                        CONVERT(a.title USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                        NULL,
                        CONVERT('manual' USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                        a.id
                    FROM admissions a
                ) ordered_items
                ORDER BY sort_date DESC, id DESC
                LIMIT 10
            ";

        case 'scholarships':
            return "
                SELECT *
                FROM (
                    SELECT
                        mc.id,
                        CONVERT(mc.title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
                        CONVERT(mc.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci AS slug,
                        CONVERT('cms' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        COALESCE(mc.updated_at, mc.published_at, mc.created_at) AS sort_date
                    FROM manual_contents mc
                    WHERE mc.content_type = 'scholarship'
                      AND mc.publication_status = 'published'
                    UNION ALL
                    SELECT
                        s.id,
                        CONVERT(s.title USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                        NULL,
                        CONVERT('manual' USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                        s.id
                    FROM scholarships s
                ) ordered_items
                ORDER BY sort_date DESC, id DESC
                LIMIT 10
            ";

        case 'schemes':
            return "
                SELECT *
                FROM (
                    SELECT
                        mc.id,
                        CONVERT(mc.title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
                        CONVERT(mc.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci AS slug,
                        CONVERT('cms' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        COALESCE(mc.updated_at, mc.published_at, mc.created_at) AS sort_date
                    FROM manual_contents mc
                    WHERE mc.content_type = 'scheme'
                      AND mc.publication_status = 'published'
                    UNION ALL
                    SELECT
                        s.id,
                        CONVERT(s.title USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                        NULL,
                        CONVERT('manual' USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                        s.id
                    FROM schemes s
                ) ordered_items
                ORDER BY sort_date DESC, id DESC
                LIMIT 10
            ";

        case 'important_links':
            return "
                SELECT *
                FROM (
                    SELECT
                        mc.id,
                        CONVERT(mc.title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title,
                        CONVERT(mc.slug USING utf8mb4) COLLATE utf8mb4_unicode_ci AS slug,
                        CONVERT('cms' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS source_type,
                        NULL AS link_url,
                        COALESCE(mc.updated_at, mc.published_at, mc.created_at) AS sort_date
                    FROM manual_contents mc
                    WHERE mc.content_type = 'important_link'
                      AND mc.publication_status = 'published'
                    UNION ALL
                    SELECT
                        il.id,
                        CONVERT(il.title USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                        NULL,
                        CONVERT('manual' USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                        CONVERT(il.link_url USING utf8mb4) COLLATE utf8mb4_unicode_ci,
                        il.id
                    FROM important_links il
                    WHERE il.status = 1
                ) ordered_items
                ORDER BY sort_date DESC, id DESC
                LIMIT 10
            ";

        default:
            return "
                SELECT id, title
                FROM {$table}
                ORDER BY id DESC
                LIMIT 10
            ";
    }
}

function homeBoxBadge(array $section, array $row): array
{
    if ($section['table'] === 'jobs' && !empty($row['last_date'])) {
        $deadline = strtotime((string) $row['last_date']);
        $daysLeft = $deadline
            ? (int) floor(($deadline - strtotime(date('Y-m-d'))) / 86400)
            : null;

        if ($daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 3) {
            return [
                $daysLeft === 0 ? 'ENDS TODAY' : 'CLOSING SOON',
                ' nn-item-badge--urgent'
            ];
        }
    }

    $updated = strtotime((string) ($row['sort_date'] ?? ''));
    if ($updated && $updated >= time() - 172800) {
        return $section['table'] === 'jobs'
            ? ['NEW', '']
            : ['UPDATED', ' nn-item-badge--updated'];
    }

    return ['', ''];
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
            if (($row['source_type'] ?? '') === 'cms') {
                $url = !empty($row['slug'])
                    ? 'important-link/' . rawurlencode((string) $row['slug'])
                    : 'content-details.php?id=' . (int) $row['id'];
            } else {
                $url = (string) ($row['link_url'] ?? '');
                $target = ' target="_blank" rel="noopener noreferrer"';
            }
            break;
        case 'results':
            if (($row['source_type'] ?? '') === 'job') {
                $url = jobPublicUrl($row, 'result');
            } elseif (($row['source_type'] ?? '') === 'cms') {
                $url = !empty($row['slug'])
                    ? 'result/' . rawurlencode((string) $row['slug'])
                    : 'content-details.php?id=' . (int) $row['id'];
            } else {
                $url = 'results.php';
            }
            break;

        case 'admit_cards':
            if (($row['source_type'] ?? '') === 'job') {
                $url = jobPublicUrl($row, 'admit_card');
            } elseif (($row['source_type'] ?? '') === 'cms') {
                $url = !empty($row['slug'])
                    ? 'admit-card/' . rawurlencode((string) $row['slug'])
                    : 'content-details.php?id=' . (int) $row['id'];
            } else {
                $url = 'admit-card.php';
            }
            break;

        case 'answer_keys':
            if (($row['source_type'] ?? '') === 'job') {
                $url = jobPublicUrl($row, 'answer_key');
            } elseif (($row['source_type'] ?? '') === 'cms') {
                $url = !empty($row['slug'])
                    ? 'answer-key/' . rawurlencode((string) $row['slug'])
                    : 'content-details.php?id=' . (int) $row['id'];
            } else {
                $url = 'answer-keys.php';
            }
            break;

        case 'syllabus':
            if (($row['source_type'] ?? '') === 'job') {
                $url = jobPublicUrl($row, 'syllabus');
            } elseif (($row['source_type'] ?? '') === 'cms') {
                $url = !empty($row['slug'])
                    ? 'syllabus/' . rawurlencode((string) $row['slug'])
                    : 'content-details.php?id=' . (int) $row['id'];
            } else {
                $url = 'syllabus.php';
            }
            break;

        case 'admissions':
            $url = (($row['source_type'] ?? '') === 'cms')
                ? (!empty($row['slug'])
                    ? 'admission/' . rawurlencode((string) $row['slug'])
                    : 'content-details.php?id=' . (int) $row['id'])
                : 'admissions.php';
            break;

        case 'scholarships':
            $url = (($row['source_type'] ?? '') === 'cms')
                ? (!empty($row['slug'])
                    ? 'scholarship/' . rawurlencode((string) $row['slug'])
                    : 'content-details.php?id=' . (int) $row['id'])
                : 'scholarships.php';
            break;

        case 'schemes':
            $url = (($row['source_type'] ?? '') === 'cms')
                ? (!empty($row['slug'])
                    ? 'scheme/' . rawurlencode((string) $row['slug'])
                    : 'content-details.php?id=' . (int) $row['id'])
                : 'schemes.php';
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
                $query  = homeBoxQuery($section['table'], $conn);
                $result = $conn->query($query);
                ?>

                <div class="col-lg-4 col-md-6">
                    <div class="home-update-box" data-section="<?php echo homeBoxEscape($section['table']); ?>">

                        <div class="home-update-box-title">
                            <span><?php echo homeBoxEscape($section['title']); ?></span>
                            <span class="nn-box-count"><?php echo $result ? (int) $result->num_rows : 0; ?> Updates</span>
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
                                    [$badgeLabel, $badgeClass] = homeBoxBadge($section, $row);
                                    $searchText = strtolower(trim(implode(' ', [
                                        $section['title'],
                                        $title,
                                        (string) ($row['department'] ?? ''),
                                        (string) ($row['location'] ?? ''),
                                        (string) ($row['qualification'] ?? ''),
                                    ])));
                                    ?>

                                    <li class="home-update-item" data-search-text="<?php echo homeBoxEscape($searchText); ?>">
                                        <span class="home-update-bullet" aria-hidden="true">&bull;</span>

                                        <a
                                            href="<?php echo homeBoxEscape($url); ?>"
                                            <?php echo $target; ?>
                                            class="box-link home-update-link"
                                            data-link-id="<?php echo homeBoxEscape($linkId); ?>"
                                        >
                                            <?php if ($badgeLabel !== ''): ?>
                                                <span class="nn-item-badge<?php echo $badgeClass; ?>"><?php echo homeBoxEscape($badgeLabel); ?></span>
                                            <?php endif; ?>
                                            <?php echo homeBoxEscape($title); ?>
                                            <?php if ($section['table'] === 'jobs' && (!empty($row['department']) || !empty($row['last_date']))): ?>
                                                <small class="nn-job-meta">
                                                    <?php echo homeBoxEscape((string) ($row['department'] ?? '')); ?>
                                                    <?php if (!empty($row['last_date']) && $row['last_date'] !== '0000-00-00'): ?>
                                                        • Last date <?php echo homeBoxEscape(date('d M Y', strtotime((string) $row['last_date']))); ?>
                                                    <?php endif; ?>
                                                </small>
                                            <?php endif; ?>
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
