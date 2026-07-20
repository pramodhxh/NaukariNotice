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
.nn-marquee-strip {
    overflow: hidden;
    background: #ffffff;
    border-top: 1px solid #eadde2;
    border-bottom: 1px solid #eadde2;
    box-shadow: 0 2px 7px rgba(80, 0, 30, 0.05);
}

.nn-marquee-track {
    display: flex;
    width: max-content;
    align-items: center;
    gap: 28px;
    padding: 7px 0;
    white-space: nowrap;
    animation: nnMarqueeMove 28s linear infinite;
}

.nn-marquee-strip:hover .nn-marquee-track {
    animation-play-state: paused;
}

.nn-marquee-item {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    flex: 0 0 auto;
}

.nn-marquee-dot {
    width: 6px;
    height: 6px;
    flex: 0 0 6px;
    border-radius: 50%;
    background: #e00000;
    animation: nnDotBlink 1s infinite;
}

.nn-marquee-link,
.nn-marquee-text {
    color: #171717;
    font-family: inherit;
    font-size: 11px;
    font-weight: 500;
    line-height: 1.2;
    text-decoration: none;
}

.nn-marquee-link:hover,
.nn-marquee-link:focus {
    color: #a0003d;
    text-decoration: underline;
}

@keyframes nnMarqueeMove {
    from {
        transform: translateX(100vw);
    }

    to {
        transform: translateX(-100%);
    }
}

@keyframes nnDotBlink {
    0%,
    100% {
        opacity: 1;
        transform: scale(1);
    }

    50% {
        opacity: 0.25;
        transform: scale(0.7);
    }
}

@media (max-width: 767px) {
    .nn-marquee-track {
        gap: 20px;
        padding: 5px 0;
        animation-duration: 24s;
    }

    .nn-marquee-item {
        gap: 5px;
    }

    .nn-marquee-link,
    .nn-marquee-text {
        font-size: 9px;
        font-weight: 400;
    }

    .nn-marquee-dot {
        width: 5px;
        height: 5px;
        flex-basis: 5px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .nn-marquee-track {
        animation: none;
        overflow-x: auto;
    }

    .nn-marquee-dot {
        animation: none;
    }
}
</style>

<div class="nn-marquee-strip" aria-label="Latest updates">
    <div class="nn-marquee-track">

        <?php if ($newsResult && $newsResult->num_rows > 0): ?>

            <?php while ($row = $newsResult->fetch_assoc()): ?>

                <?php
                $newsText = trim((string) ($row['news'] ?? ''));
                $newsLink = trim((string) ($row['news_link'] ?? ''));
                ?>

                <?php if ($newsText !== ''): ?>

                    <div class="nn-marquee-item">

                        <span class="nn-marquee-dot" aria-hidden="true"></span>

                        <?php if ($newsLink !== ''): ?>

                            <a
                                href="<?php echo htmlspecialchars(
                                    $newsLink,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                class="nn-marquee-link"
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

                            <span class="nn-marquee-text">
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

        <?php endif; ?>

    </div>
</div>
