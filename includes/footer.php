<?php
if (!defined('SITE_URL')) {
    require_once __DIR__ . '/config.php';
}

$baseUrl = rtrim(SITE_URL, '/');

/*
|--------------------------------------------------------------------------
| Social Media Links
|--------------------------------------------------------------------------
| Replace the empty values with your real profile/channel URLs.
*/
$socialLinks = [
    'twitter'   => '',
    'facebook'  => 'https://www.facebook.com/profile.php?id=61591909117618',
    'telegram'  => '',
    'instagram' => '',
    'whatsapp'  => '',
];

$socialItems = [
    'twitter' => [
        'label' => 'Twitter',
        'icon'  => 'bi-twitter-x',
    ],
    'facebook' => [
        'label' => 'Facebook',
        'icon'  => 'bi-facebook',
    ],
    'telegram' => [
        'label' => 'Telegram',
        'icon'  => 'bi-telegram',
    ],
    'instagram' => [
        'label' => 'Instagram',
        'icon'  => 'bi-instagram',
    ],
    'whatsapp' => [
        'label' => 'WhatsApp',
        'icon'  => 'bi-whatsapp',
    ],
];
?>

<footer class="nn-footer-v3">
    <div class="container">

        <div class="nn-footer-v3__top">

            <section class="nn-footer-v3__brand">
                <div class="nn-footer-v3__brand-head">
                    <div class="nn-footer-v3__brand-mark" aria-hidden="true">NN</div>

                    <div>
                        <h3>NaukariNotice</h3>
                        <p class="nn-footer-v3__tagline">
                            India's Government Job Portal
                        </p>
                    </div>
                </div>

                <p class="nn-footer-v3__description">
                    Government job updates, results, admit cards, answer keys,
                    syllabi, admissions, scholarships, and schemes.
                </p>

                <div class="nn-footer-v3__trust">
                    <span><i class="bi bi-shield-check"></i> Official links</span>
                    <span><i class="bi bi-arrow-repeat"></i> Regular updates</span>
                    <span><i class="bi bi-lock-fill"></i> Secure HTTPS</span>
                    <span><i class="bi bi-phone"></i> Mobile friendly</span>
                </div>
            </section>

            <section class="nn-footer-v3__group">
                <h4><i class="bi bi-briefcase-fill"></i> Job Updates</h4>

                <nav class="nn-footer-v3__links" aria-label="Job update links">
                    <a href="<?php echo $baseUrl; ?>/jobs.php">
                        <i class="bi bi-chevron-right"></i> Latest Jobs
                    </a>

                    <a href="<?php echo $baseUrl; ?>/private-jobs.php">
                        <i class="bi bi-chevron-right"></i> Private Jobs
                    </a>

                    <a href="<?php echo $baseUrl; ?>/nn-news">
                        <i class="bi bi-chevron-right"></i> NN News
                    </a>

                    <a href="<?php echo $baseUrl; ?>/results.php">
                        <i class="bi bi-chevron-right"></i> Results
                    </a>

                    <a href="<?php echo $baseUrl; ?>/admit-card.php">
                        <i class="bi bi-chevron-right"></i> Admit Card
                    </a>

                    <a href="<?php echo $baseUrl; ?>/answer-keys.php">
                        <i class="bi bi-chevron-right"></i> Answer Key
                    </a>

                    <a href="<?php echo $baseUrl; ?>/syllabus.php">
                        <i class="bi bi-chevron-right"></i> Syllabus
                    </a>

                    <a href="<?php echo $baseUrl; ?>/admissions.php">
                        <i class="bi bi-chevron-right"></i> Admissions
                    </a>

                    <a href="<?php echo $baseUrl; ?>/scholarships.php">
                        <i class="bi bi-chevron-right"></i> Scholarships
                    </a>

                    <a href="<?php echo $baseUrl; ?>/schemes.php">
                        <i class="bi bi-chevron-right"></i> Schemes
                    </a>
                </nav>
            </section>

            <section class="nn-footer-v3__group">
                <h4><i class="bi bi-file-earmark-text-fill"></i> Trust &amp; Policies</h4>

                <nav class="nn-footer-v3__links" aria-label="Trust and policy links">
                    <a href="<?php echo $baseUrl; ?>/about-us.php">
                        <i class="bi bi-chevron-right"></i> About Us
                    </a>

                    <a href="<?php echo $baseUrl; ?>/privacy-policy.php">
                        <i class="bi bi-chevron-right"></i> Privacy Policy
                    </a>

                    <a href="<?php echo $baseUrl; ?>/disclaimer.php">
                        <i class="bi bi-chevron-right"></i> Disclaimer
                    </a>

                    <a href="<?php echo $baseUrl; ?>/editorial-policy.php">
                        <i class="bi bi-chevron-right"></i> Editorial Policy
                    </a>

                    <a href="<?php echo $baseUrl; ?>/why-trust-us.php">
                        <i class="bi bi-chevron-right"></i> Why Trust Us
                    </a>

                    <a href="<?php echo $baseUrl; ?>/terms-and-conditions.php">
                        <i class="bi bi-chevron-right"></i> Terms &amp; Conditions
                    </a>

                    <a href="<?php echo $baseUrl; ?>/dmca-policy.php">
                        <i class="bi bi-chevron-right"></i> DMCA Policy
                    </a>

                    <a href="<?php echo $baseUrl; ?>/site-map">
                        <i class="bi bi-diagram-3-fill"></i> Site Map
                    </a>

                    <a href="<?php echo $baseUrl; ?>/contact-us.php">
                        <i class="bi bi-chevron-right"></i> Contact Us
                    </a>
                </nav>
            </section>

            <section class="nn-footer-v3__group nn-footer-v3__social-group">
                <h4><i class="bi bi-people-fill"></i> Connect With Us</h4>

                <div class="nn-footer-v3__socials">
                    <?php foreach ($socialItems as $socialKey => $socialItem): ?>
                        <?php
                        $socialUrl = trim((string) ($socialLinks[$socialKey] ?? ''));
                        $hasSocialUrl = $socialUrl !== '';
                        ?>

                        <?php if ($hasSocialUrl): ?>
                            <a
                                class="nn-footer-v3__social nn-footer-v3__social--<?php echo htmlspecialchars($socialKey, ENT_QUOTES, 'UTF-8'); ?>"
                                href="<?php echo htmlspecialchars($socialUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="<?php echo htmlspecialchars($socialItem['label'], ENT_QUOTES, 'UTF-8'); ?>"
                            >
                                <i class="bi <?php echo htmlspecialchars($socialItem['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                <span><?php echo htmlspecialchars($socialItem['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </a>
                        <?php else: ?>
                            <span
                                class="nn-footer-v3__social nn-footer-v3__social--disabled nn-footer-v3__social--<?php echo htmlspecialchars($socialKey, ENT_QUOTES, 'UTF-8'); ?>"
                                title="Add the official <?php echo htmlspecialchars($socialItem['label'], ENT_QUOTES, 'UTF-8'); ?> link in includes/footer.php"
                            >
                                <i class="bi <?php echo htmlspecialchars($socialItem['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                <span><?php echo htmlspecialchars($socialItem['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <p class="nn-footer-v3__independent">
                    NaukariNotice is not a government website.
                </p>
            </section>

        </div>

        <div class="nn-footer-v3__visitor">
            <span>
                <i class="bi bi-people"></i>
                Total Visitors:
                <strong><?php echo (int) ($totalVisitors ?? 0); ?></strong>
            </span>

            <span>
                Today:
                <strong><?php echo (int) ($todayVisitors ?? 0); ?></strong>
            </span>
        </div>

        <div class="nn-footer-v3__bottom">
            <span>
                &copy; <?php echo date('Y'); ?>
                <strong>NaukariNotice.in</strong>
            </span>

            <span>
                Verify every application from the official notification.
            </span>

            <button
                type="button"
                class="nn-footer-v3__top-button"
                id="nnFooterBackToTop"
                aria-label="Back to top"
            >
                <i class="bi bi-chevron-up"></i>
            </button>
        </div>

    </div>
</footer>

<style>
.nn-footer-v3 {
    position: relative;
    margin-top: 32px;
    overflow: hidden;
    border-top: 1px solid rgba(148, 163, 184, .22);
    background:
        radial-gradient(circle at 8% 0%, rgba(16, 185, 129, .08), transparent 28%),
        radial-gradient(circle at 94% 10%, rgba(37, 99, 235, .10), transparent 30%),
        linear-gradient(145deg, #071320 0%, #081827 52%, #06111d 100%);
    color: #d9e2ec;
}

.nn-footer-v3 > .container {
    position: relative;
    z-index: 1;
}

.nn-footer-v3__top {
    display: grid;
    grid-template-columns: 1.35fr 1fr 1fr 1.15fr;
    gap: 0;
    padding: 34px 0 22px;
}

.nn-footer-v3__brand,
.nn-footer-v3__group {
    min-width: 0;
    padding: 0 25px;
    border-left: 1px solid rgba(148, 163, 184, .22);
}

.nn-footer-v3__brand {
    padding-left: 0;
    border-left: 0;
}

.nn-footer-v3__social-group {
    padding-right: 0;
}

.nn-footer-v3__brand-head {
    display: flex;
    align-items: center;
    gap: 11px;
    margin-bottom: 12px;
}

.nn-footer-v3__brand-mark {
    display: grid;
    width: 54px;
    height: 54px;
    flex: 0 0 54px;
    place-items: center;
    border: 1px solid rgba(255, 209, 102, .45);
    border-radius: 15px;
    background: rgba(255, 255, 255, .05);
    color: #ffd166;
    font-size: 18px;
    font-weight: 800;
}

.nn-footer-v3 h3,
.nn-footer-v3 h4,
.nn-footer-v3 p {
    margin-top: 0;
}

.nn-footer-v3 h3 {
    margin-bottom: 1px;
    color: #fff;
    font-size: 24px;
    font-weight: 800;
}

.nn-footer-v3__tagline {
    margin-bottom: 0;
    color: #ffd166;
    font-size: 12px;
    font-weight: 700;
}

.nn-footer-v3__description {
    margin-bottom: 14px;
    color: #bdc9d6;
    font-size: 13px;
    line-height: 1.65;
}

.nn-footer-v3__trust {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 7px;
}

.nn-footer-v3__trust span {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 6px;
    padding: 7px 8px;
    border: 1px solid rgba(148, 163, 184, .16);
    border-radius: 8px;
    background: rgba(255, 255, 255, .045);
    color: #dce7f2;
    font-size: 10px;
    font-weight: 600;
}

.nn-footer-v3__trust i {
    color: #2dd4bf;
}

.nn-footer-v3__group h4 {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 14px;
    color: #fff;
    font-size: 16px;
    font-weight: 800;
}

.nn-footer-v3__group h4 i {
    color: #ffd166;
}

.nn-footer-v3__links {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1px;
}

.nn-footer-v3__links a {
    display: flex;
    align-items: center;
    gap: 5px;
    min-height: 29px;
    color: #c7d1dc;
    font-size: 12px;
    text-decoration: none;
    transition: color .18s ease, transform .18s ease;
}

.nn-footer-v3__links a i {
    color: #fbbf24;
    font-size: 10px;
}

.nn-footer-v3__links a:hover,
.nn-footer-v3__links a:focus-visible {
    color: #fff;
    transform: translateX(3px);
}

.nn-footer-v3__socials {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 13px 8px;
}

.nn-footer-v3__social {
    display: flex;
    min-width: 0;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    color: #dce7f2;
    font-size: 9px;
    text-align: center;
    text-decoration: none;
}

.nn-footer-v3__social i {
    display: grid;
    width: 41px;
    height: 41px;
    place-items: center;
    border: 1px solid rgba(255, 255, 255, .18);
    border-radius: 50%;
    color: #fff;
    font-size: 19px;
    box-shadow: 0 9px 20px rgba(0, 0, 0, .22);
    transition: transform .18s ease, box-shadow .18s ease;
}

.nn-footer-v3__social:hover i,
.nn-footer-v3__social:focus-visible i {
    transform: translateY(-3px);
    box-shadow: 0 13px 25px rgba(0, 0, 0, .3);
}

.nn-footer-v3__social--twitter i {
    background: #111827;
}

.nn-footer-v3__social--facebook i {
    background: #1877f2;
}

.nn-footer-v3__social--telegram i {
    background: #229ed9;
}

.nn-footer-v3__social--instagram i {
    background:
        radial-gradient(circle at 30% 105%, #fdf497 0 8%, #fd5949 32%, #d6249f 58%, #285aeb 92%);
}

.nn-footer-v3__social--whatsapp i {
    background: #25d366;
}

.nn-footer-v3__social--disabled {
    cursor: default;
    opacity: .76;
}

.nn-footer-v3__independent {
    margin: 15px 0 0;
    padding: 8px 9px;
    border-left: 3px solid #ffd166;
    background: rgba(255, 255, 255, .04);
    color: #aebdcb;
    font-size: 10px;
    line-height: 1.45;
}

.nn-footer-v3__visitor {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 20px;
    padding: 9px 12px;
    border-top: 1px solid rgba(148, 163, 184, .2);
    border-bottom: 1px solid rgba(148, 163, 184, .2);
    background: rgba(255, 255, 255, .025);
    color: #aebdcb;
    font-size: 11px;
}

.nn-footer-v3__visitor span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.nn-footer-v3__visitor strong,
.nn-footer-v3__visitor i {
    color: #ffd166;
}

.nn-footer-v3__bottom {
    display: grid;
    grid-template-columns: 1fr 1fr 38px;
    gap: 14px;
    align-items: center;
    padding: 15px 0 13px;
    color: #9faebe;
    font-size: 11px;
}

.nn-footer-v3__bottom strong {
    color: #ffd166;
}

.nn-footer-v3__top-button {
    display: grid;
    width: 36px;
    height: 36px;
    place-items: center;
    border: 1px solid rgba(148, 163, 184, .36);
    border-radius: 50%;
    background: rgba(255, 255, 255, .05);
    color: #fff;
    cursor: pointer;
}

.nn-footer-v3__top-button:hover,
.nn-footer-v3__top-button:focus-visible {
    border-color: #ffd166;
    background: rgba(255, 209, 102, .1);
}

@media (max-width: 991.98px) {
    .nn-footer-v3__top {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        row-gap: 25px;
    }

    .nn-footer-v3__brand,
    .nn-footer-v3__group {
        padding: 0 18px;
    }

    .nn-footer-v3__brand,
    .nn-footer-v3__group:nth-child(3) {
        padding-left: 0;
        border-left: 0;
    }
}

@media (max-width: 767.98px) {
    .nn-footer-v3 {
        margin-top: 18px;
    }

    .nn-footer-v3__top {
        grid-template-columns: 1fr;
        gap: 15px;
        padding: 22px 0 15px;
    }

    .nn-footer-v3__brand,
    .nn-footer-v3__group,
    .nn-footer-v3__social-group {
        padding: 0;
        border-left: 0;
    }

    .nn-footer-v3__brand-mark {
        width: 42px;
        height: 42px;
        flex-basis: 42px;
        border-radius: 11px;
        font-size: 14px;
    }

    .nn-footer-v3 h3 {
        font-size: 19px;
    }

    .nn-footer-v3__tagline {
        font-size: 9px;
    }

    .nn-footer-v3__description {
        margin-bottom: 10px;
        font-size: 10px;
        line-height: 1.5;
    }

    .nn-footer-v3__trust {
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 4px;
    }

    .nn-footer-v3__trust span {
        justify-content: center;
        gap: 2px;
        padding: 6px 2px;
        overflow: hidden;
        border-radius: 7px;
        font-size: 7px;
        text-align: center;
        white-space: nowrap;
    }

    /*
     * Mobile footer menus remain horizontal.
     * Each menu is displayed as a compact multi-column row.
     */
    .nn-footer-v3__group {
        padding-top: 12px;
        border-top: 1px solid rgba(148, 163, 184, .18);
    }

    .nn-footer-v3__group h4 {
        margin-bottom: 8px;
        font-size: 11px;
    }

    .nn-footer-v3__links {
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 4px;
    }

    .nn-footer-v3__links a {
        min-height: 27px;
        justify-content: center;
        gap: 2px;
        padding: 5px 2px;
        overflow: hidden;
        border: 1px solid rgba(148, 163, 184, .14);
        border-radius: 6px;
        background: rgba(255, 255, 255, .035);
        font-size: 7px;
        text-align: center;
        white-space: nowrap;
    }

    .nn-footer-v3__links a i {
        display: none;
    }

    .nn-footer-v3__socials {
        display: flex;
        justify-content: center;
        gap: 11px;
    }

    .nn-footer-v3__social {
        flex: 0 0 48px;
        gap: 4px;
        font-size: 7px;
    }

    .nn-footer-v3__social i {
        width: 32px;
        height: 32px;
        font-size: 15px;
    }

    .nn-footer-v3__independent {
        margin-top: 10px;
        font-size: 8px;
    }

    .nn-footer-v3__visitor {
        gap: 12px;
        padding: 7px 4px;
        font-size: 8px;
    }

    .nn-footer-v3__bottom {
        grid-template-columns: 1fr 32px;
        gap: 8px;
        padding: 11px 0 74px;
        font-size: 8px;
    }

    .nn-footer-v3__bottom span:nth-child(2) {
        grid-column: 1 / -1;
        grid-row: 2;
    }

    .nn-footer-v3__top-button {
        width: 30px;
        height: 30px;
    }
}
</style>

<nav class="nn-mobile-bottom-nav" aria-label="Mobile navigation">
    <a href="<?php echo $baseUrl; ?>/">
        <i class="bi bi-house-door-fill"></i>
        <span>Home</span>
    </a>

    <a href="<?php echo $baseUrl; ?>/jobs.php">
        <i class="bi bi-briefcase-fill"></i>
        <span>Jobs</span>
    </a>

    <a href="<?php echo $baseUrl; ?>/results.php">
        <i class="bi bi-trophy-fill"></i>
        <span>Results</span>
    </a>

    <a href="<?php echo $baseUrl; ?>/private-jobs.php">
        <i class="bi bi-building-check"></i>
        <span>Private</span>
    </a>

    <a href="<?php echo $baseUrl; ?>/search.php">
        <i class="bi bi-search"></i>
        <span>Search</span>
    </a>
</nav>

<script>
(function () {
    const backToTopButton = document.getElementById('nnFooterBackToTop');

    if (!backToTopButton) {
        return;
    }

    backToTopButton.addEventListener('click', function () {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
})();
</script>

<script src="<?php echo htmlspecialchars(assetUrl('js/home-ux.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
