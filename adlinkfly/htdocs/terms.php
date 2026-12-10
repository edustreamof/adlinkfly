<?php require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> – Terms of Service</title>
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
    <h1>Terms of Service</h1>
    <div class="muted">Last updated: <?= date('F d, Y') ?></div>
    <p>By using <?= SITE_NAME ?>, you agree to the following terms.</p>
    <h4>Acceptable Use</h4>
    <p>You agree not to create links that lead to illegal content, malware, phishing, spam, or any material that violates applicable laws. Abusive accounts will be terminated without notice.</p>
    <h4>Links and Content</h4>
    <p>We are not responsible for the content of destination websites. Users are solely responsible for the links they create and share.</p>
    <h4>Advertisements</h4>
    <p>Visitors to short links may be shown advertisements from third-party networks before reaching their destination. By using the service, you consent to these advertisements being displayed.</p>
    <h4>Account Security</h4>
    <p>You are responsible for keeping your account credentials and API keys confidential. Notify us immediately if you suspect unauthorised access.</p>
    <h4>Termination</h4>
    <p>We reserve the right to suspend or terminate accounts that violate these terms or that generate fraudulent traffic.</p>
    <h4>Limitation of Liability</h4>
    <p>The service is provided "as is" without warranties of any kind. We are not liable for any damages arising from use of the service.</p>
    <h4>Changes</h4>
    <p>We may update these terms. Continued use after updates constitutes acceptance.</p>
    <p class="mt-4"><a href="/">← Back to home</a></p>
</div>
</body>
</html>