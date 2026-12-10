<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> – Privacy Policy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body{background:#F8F9FC;font-family:'Inter',system-ui,sans-serif;color:#1F2937;line-height:1.7}
        .wrap{max-width:780px;margin:0 auto;padding:3rem 1.5rem}
        h1{font-weight:800;font-size:2rem;margin-bottom:.5rem}
        .muted{color:#6B7280;font-size:.9rem;margin-bottom:2rem}
        h4{font-weight:700;font-size:1.1rem;margin:1.75rem 0 .5rem}
        p{color:#4B5563}
        a{color:#6C5CE7}
    </style>
</head>
<body>
<div class="wrap">
    <h1>Privacy Policy</h1>
    <div class="muted">Last updated: <?= date('F d, Y') ?></div>
    <p>This policy describes how <?= SITE_NAME ?> collects and uses information when you use our URL shortening service.</p>
    <h4>Information We Collect</h4>
    <p>We collect email addresses and usernames when you register. We also collect IP addresses, user-agent strings, and referrer data whenever a short link is visited for the purposes of analytics, security, and abuse prevention.</p>
    <h4>How We Use Your Information</h4>
    <p>Your data is used to operate the service, prevent abuse, provide analytics to link creators, and improve the platform. We do not sell personal information.</p>
    <h4>Cookies</h4>
    <p>We use cookies for session management. Third-party ad networks (such as Monetag, Adsterra, or Google AdSense) may set their own cookies when you visit pages displayed before the destination.</p>
    <h4>Third-Party Services</h4>
    <p>We use Cloudflare (hosting, Turnstile bot protection) and may show advertisements from third-party networks. These providers have their own privacy policies.</p>
    <h4>Your Rights</h4>
    <p>You may request deletion of your account at any time by contacting us. All associated links will be removed from our database.</p>
    <h4>Contact</h4>
    <p>Questions? Email <a href="mailto:support@<?= $_SERVER['HTTP_HOST'] ?>">support@<?= $_SERVER['HTTP_HOST'] ?></a>.</p>
    <p class="mt-4"><a href="/">← Back to home</a></p>
</div>
</body>
</html>