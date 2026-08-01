<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: public, max-age=300');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'self' mailto:; frame-ancestors 'self'");
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title>Player Data Deletion | NN Chess Arena</title>
    <style>
        :root { color-scheme: dark; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; color: #f7e8bf; background: radial-gradient(circle at top, #26375b 0, #111a30 42%, #080d19 100%); }
        main { width: min(760px, calc(100% - 28px)); margin: 42px auto; padding: clamp(24px, 5vw, 44px); border: 1px solid rgba(230,185,85,.48); border-radius: 22px; background: rgba(12,18,33,.93); box-shadow: 0 24px 70px rgba(0,0,0,.42); }
        .brand { margin: 0 0 8px; color: #e8bc5b; font-size: 14px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        h1 { margin: 0; color: #fff7df; font-size: clamp(28px, 5vw, 42px); line-height: 1.1; }
        h2 { margin: 30px 0 10px; color: #f1ca72; font-size: 20px; }
        p, li { color: #d9d9df; font-size: 16px; line-height: 1.65; }
        ol, ul { padding-left: 22px; }
        .request { display: inline-flex; align-items: center; justify-content: center; min-height: 48px; margin-top: 10px; padding: 0 18px; border-radius: 12px; color: #171207; background: linear-gradient(135deg, #f8d883, #d89a2d); font-weight: 800; text-decoration: none; }
        .note { margin-top: 24px; padding: 14px 16px; border-left: 3px solid #e5b653; border-radius: 8px; background: rgba(229,182,83,.09); }
        footer { margin-top: 34px; padding-top: 18px; border-top: 1px solid rgba(255,255,255,.12); color: #aeb4c2; font-size: 14px; }
        footer a { color: #e8c875; }
    </style>
</head>
<body>
<main>
    <p class="brand">NN Chess Arena</p>
    <h1>Player Data Deletion</h1>
    <p>You may request deletion of your NN Chess Arena player account and the personal data connected through Facebook or Google at any time.</p>

    <h2>How to request deletion</h2>
    <ol>
        <li>Email us from the address connected to your player account, when an email is available.</li>
        <li>Use the subject <strong>NN Chess Arena Data Deletion Request</strong>.</li>
        <li>Include your in-game display name and the login provider you used (Facebook or Google). If visible, also include your NN Chess Player ID.</li>
    </ol>
    <a class="request" href="mailto:naukarinotice@gmail.com?subject=NN%20Chess%20Arena%20Data%20Deletion%20Request">Email a deletion request</a>

    <h2>What happens next</h2>
    <p>We may ask for limited information to confirm account ownership. After verification, we will delete or irreversibly anonymize the linked social identity, profile details, avatar reference, game history association, settings and virtual-coin account within 30 days.</p>

    <h2>Limited retention</h2>
    <p>Records that must be retained for legal, security, fraud-prevention or financial-accounting obligations may be kept only for the required period and will not be used for gameplay or marketing.</p>

    <p class="note">Removing NN Chess Arena from your Facebook settings does not automatically identify which historical game record belongs to you. Sending the request above ensures that we can verify and complete deletion.</p>

    <footer>
        Contact: <a href="mailto:naukarinotice@gmail.com">naukarinotice@gmail.com</a><br>
        <a href="../privacy-policy.php">Privacy Policy</a> · <a href="../terms-and-conditions.php">Terms of Service</a>
    </footer>
</main>
</body>
</html>
