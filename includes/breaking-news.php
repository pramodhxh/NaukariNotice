<?php
include_once __DIR__ . '/db.php';

$news_result = $conn->query("
    SELECT news, news_link
    FROM breaking_news
    WHERE status = 1
    ORDER BY sort_order ASC, id DESC
");

$colors = [
    '#ffff00',
    '#00ffff',
    '#00ff00',
    '#ffffff',
    '#ffb703',
    '#90ee90',
    '#ffcccb'
];

$i = 0;
?>

<style>
.breaking-glow-box{
    background:linear-gradient(90deg,#7f1d1d,#dc2626,#991b1b);
    color:white;
    padding:4px 0;
    border-bottom:2px solid #facc15;
}

.breaking-label{
    font-weight:900;
    min-width:36px;
    font-size:0;
    color:#fff;
    text-shadow:0 0 5px #fff,0 0 10px #facc15;
}

.live-fire{
    display:inline-block;
    font-size:20px;
    animation:fireFlame .18s infinite alternate;
    filter:
        drop-shadow(0 0 5px #ff4500)
        drop-shadow(0 0 10px #ff6600)
        drop-shadow(0 0 18px #ffaa00);
}

@keyframes fireFlame{
    0%{
        transform:scale(1) rotate(-4deg);
    }

    50%{
        transform:scale(1.18) rotate(4deg);
    }

    100%{
        transform:scale(1.05) rotate(-2deg);
    }
}

.breaking-link{
    font-weight:700;
    font-size:12px;
    text-decoration:none;
    margin-right:24px;
    letter-spacing:.2px;
}

.breaking-link:hover{
    text-decoration:underline;
    filter:brightness(1.3);
}
</style>

<div class="breaking-glow-box">
    <div class="container d-flex align-items-center">

        <div class="breaking-label me-2" aria-label="Latest updates">
            <span class="live-fire" aria-hidden="true">🔥</span>
        </div>

        <marquee
            scrollamount="8"
            class="flex-grow-1"
            onmouseover="this.stop();"
            onmouseout="this.start();">

            <?php
            if ($news_result && $news_result->num_rows > 0) {

                while ($row = $news_result->fetch_assoc()) {

                    $color = $colors[$i % count($colors)];

                    if (!empty($row['news_link'])) {
                        echo '<a href="' . htmlspecialchars($row['news_link']) . '" target="_blank" class="breaking-link" style="color:' . $color . ';">';
                        echo htmlspecialchars($row['news']);
                        echo '</a>';
                    } else {
                        echo '<span class="breaking-link" style="color:' . $color . ';">';
                        echo htmlspecialchars($row['news']);
                        echo '</span>';
                    }

                    $i++;
                }

            } else {
                echo '<span class="breaking-link" style="color:#ffff00;">Welcome to NaukriNotice - Latest Jobs, Results and Admit Cards.</span>';
            }
            ?>

        </marquee>

    </div>
</div>