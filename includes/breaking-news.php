<?php
include_once __DIR__ . '/db.php';

$newsResult = $conn->query("
    SELECT news, news_link
    FROM breaking_news
    WHERE status = 1
    ORDER BY sort_order ASC, id DESC
    LIMIT 5
");
?>

<style>
.nn-update-strip {
    padding: 9px 0;
    background: #ffffff;
    border-top: 1px solid #eadde2;
    border-bottom: 1px solid #eadde2;
    box-shadow: 0 2px 8px rgba(80, 0, 30, 0.06);
}

.nn-update-strip-inner {
    display: flex;
    align-items: stretch;
    width: 100%;
    overflow: hidden;
}

.nn-update-item {
    position: relative;
    display: flex;
    align-items: flex-start;
    gap: 6px;
    flex: 1 1 0;
    min-width: 0;
    max-width: none;
    padding: 7px 12px;
    border-right: 1px solid #eadde2;
}

.nn-update-item:first-child {
    border-left: 1px solid #eadde2;
}

.nn-new-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    margin-top: 2px;
    padding: 2px 5px;
    background: #ff1717;
    color: #ffffff;
    border-radius: 4px;
    font-size: 8px;
    line-height: 1.2;
    font-weight: 800;
    text-transform: uppercase;
    box-shadow: 0 1px 3px rgba(180, 0, 0, 0.25);
}

.nn-update-link,
.nn-update-text {
    display: -webkit-box;
    overflow: hidden;
    color: #171717;
    font-size: 13px;
    font-weight: 500;
    line-height: 1.45;
    text-decoration: none;
    overflow-wrap: anywhere;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
}

.nn-update-link:hover,
.nn-update-link:focus {
    color: #a0003d;
    text-decoration: underline;
}

.nn-update-empty {
    width: 100%;
    padding: 7px 18px;
    color: #555555;
    font-size: 13px;
    font-weight: 500;
    text-align: center;
}

@media (max-width: 767px) {
    .nn-update-strip {
        padding: 5px 0;
    }

    .nn-update-strip .container {
        width: 100%;
        max-width: 100%;
        padding-left: 5px;
        padding-right: 5px;
    }

    .nn-update-strip-inner {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        width: 100%;
        overflow: visible;
        gap: 0;
    }

    .nn-update-item {
        width: auto;
        max-width: none;
        min-width: 0;
        display: flex;
        align-items: flex-start;
        gap: 4px;
        padding: 6px 5px;
        border-right: 1px solid #eadde2;
        border-bottom: 1px solid #eadde2;
        border-left: 0;
    }

    .nn-update-item:nth-child(2n) {
        border-right: 0;
    }

    .nn-update-item:nth-last-child(-n+2) {
        border-bottom: 0;
    }

    .nn-update-link,
    .nn-update-text {
        font-family: Inter, Roboto, Arial, sans-serif;
        display: block;
        overflow: visible;
        font-size: 8px;
        line-height: 1.15;
        font-weight: 500;
        white-space: normal;
        overflow-wrap: anywhere;
        word-break: normal;
        -webkit-line-clamp: unset;
    }

    .nn-new-badge {
        flex: 0 0 auto;
        margin-top: 1px;
        padding: 1px 3px;
        border-radius: 2px;
        font-size: 6px;
        line-height: 1.1;
    }
}

@media (max-width: 390px) {
    .nn-update-item {
        gap: 3px;
        padding: 5px 4px;
    }

    .nn-update-link,
    .nn-update-text {
        font-family: Inter, Roboto, Arial, sans-serif;
        font-size: 8px;
        line-height: 1.2;
    }

    .nn-new-badge {
        font-size: 5px;
    }
}
</style>

<div class="nn-update-strip" aria-label="Latest updates">
    <div class="container">
        <div class="nn-update-strip-inner">

            <?php if ($newsResult && $newsResult->num_rows > 0): ?>

                <?php while ($row = $newsResult->fetch_assoc()): ?>

                    <?php
                    $newsText = trim((string) ($row['news'] ?? ''));
                    $newsLink = trim((string) ($row['news_link'] ?? ''));
                    ?>

                    <?php if ($newsText !== ''): ?>

                        <div class="nn-update-item">

                            <span class="nn-new-badge">NEW</span>

                            <?php if ($newsLink !== ''): ?>

                                <a
                                    href="<?php echo htmlspecialchars(
                                        $newsLink,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>"
                                    class="nn-update-link"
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

                                <span class="nn-update-text">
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
                    Latest government jobs, results, admit cards and schemes.
                </div>

            <?php endif; ?>

        </div>
    </div>
</div>
