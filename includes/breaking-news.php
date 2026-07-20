<?php
include_once __DIR__ . '/db.php';

$newsResult = $conn->query("
    SELECT news, news_link
    FROM breaking_news
    WHERE status = 1
    ORDER BY sort_order ASC, id DESC
    LIMIT 4
");
?>

<style>
.nn-update-strip {
    padding: 5px 0;
    background: #ffffff;
    border-top: 1px solid #eadde2;
    border-bottom: 1px solid #eadde2;
    box-shadow: 0 2px 7px rgba(80, 0, 30, 0.05);
}

.nn-update-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    width: 100%;
    border-left: 1px solid #eadde2;
    border-top: 1px solid #eadde2;
}

.nn-update-item {
    display: flex;
    align-items: center;
    min-width: 0;
    gap: 7px;
    padding: 7px 12px;
    border-right: 1px solid #eadde2;
    border-bottom: 1px solid #eadde2;
}

.nn-update-dot {
    width: 7px;
    height: 7px;
    flex: 0 0 7px;
    border-radius: 50%;
    background: #e00000;
    box-shadow: 0 0 0 rgba(224, 0, 0, 0.55);
    animation: nnDotBlink 1.1s infinite;
}

@keyframes nnDotBlink {
    0%,
    100% {
        opacity: 1;
        transform: scale(1);
        box-shadow: 0 0 0 0 rgba(224, 0, 0, 0.45);
    }

    50% {
        opacity: 0.3;
        transform: scale(0.72);
        box-shadow: 0 0 0 4px rgba(224, 0, 0, 0);
    }
}

.nn-update-link,
.nn-update-text {
    display: block;
    min-width: 0;
    overflow: hidden;
    color: #171717;
    font-family: inherit;
    font-size: 11px;
    font-weight: 500;
    line-height: 1.2;
    letter-spacing: 0;
    text-decoration: none;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.nn-update-link:hover,
.nn-update-link:focus {
    color: #a0003d;
    text-decoration: underline;
}

.nn-update-empty {
    grid-column: 1 / -1;
    padding: 8px 12px;
    color: #555555;
    font-size: 11px;
    text-align: center;
}

@media (prefers-reduced-motion: reduce) {
    .nn-update-dot {
        animation: none;
    }
}

@media (max-width: 767px) {
    .nn-update-strip {
        padding: 3px 0;
    }

    .nn-update-strip .container {
        width: 100%;
        max-width: 100%;
        padding-right: 4px;
        padding-left: 4px;
    }

    .nn-update-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .nn-update-item {
        gap: 4px;
        min-width: 0;
        padding: 3px 3px;
    }

    .nn-update-dot {
        width: 4px;
        height: 4px;
        flex-basis: 4px;
    }

    .nn-update-link,
    .nn-update-text {
        font-size: 7px;
        font-weight: 400;
        line-height: 1.05;
    }
}

@media (max-width: 390px) {
    .nn-update-item {
        gap: 3px;
        padding: 4px 3px;
    }

    .nn-update-link,
    .nn-update-text {
        font-size: 6.5px;
    }

    .nn-update-dot {
        width: 4px;
        height: 4px;
        flex-basis: 4px;
    }
}
</style>

<div class="nn-update-strip" aria-label="Latest updates">
    <div class="container">
        <div class="nn-update-grid">

            <?php if ($newsResult && $newsResult->num_rows > 0): ?>

                <?php while ($row = $newsResult->fetch_assoc()): ?>

                    <?php
                    $newsText = trim((string) ($row['news'] ?? ''));
                    $newsLink = trim((string) ($row['news_link'] ?? ''));
                    ?>

                    <?php if ($newsText !== ''): ?>

                        <div class="nn-update-item">

                            <span
                                class="nn-update-dot"
                                aria-hidden="true"
                            ></span>

                            <?php if ($newsLink !== ''): ?>

                                <a
                                    href="<?php echo htmlspecialchars(
                                        $newsLink,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>"
                                    class="nn-update-link"
                                    title="<?php echo htmlspecialchars(
                                        $newsText,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <?php echo htmlspecialchars(
                                        $newsText,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </a>

                            <?php else: ?>

                                <span
                                    class="nn-update-text"
                                    title="<?php echo htmlspecialchars(
                                        $newsText,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>"
                                >
                                    <?php echo htmlspecialchars(
                                        $newsText,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </span>

                            <?php endif; ?>

                        </div>

                    <?php endif; ?>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="nn-update-empty">
                    Latest government jobs, results and admit-card updates.
                </div>

            <?php endif; ?>

        </div>
    </div>
</div>
