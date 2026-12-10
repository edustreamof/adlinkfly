<?php
require_once __DIR__ . '/config.php';
if (!isset($_SESSION['user_id'])) { header('Location: /login'); exit; }
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> – Support</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body{background:#F8F9FC;font-family:'Inter',system-ui,sans-serif;color:#1F2937}
        .main{margin-left:240px;padding:1.5rem 2rem}
        h1{font-weight:800;font-size:1.6rem}
        .panel{background:#fff;border-radius:16px;padding:1.5rem;box-shadow:0 2px 8px rgba(0,0,0,.04);border:1px solid #EEF0F6}
        @media(max-width:992px){.main{margin-left:0;padding:1rem}}
    </style>
</head>
<body>
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="main">
    <h1 class="mb-1">Support</h1>
    <p class="text-muted mb-4">We're here to help</p>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="panel">
                <h5 style="font-weight:700"><i class="bi bi-envelope"></i> Contact Us</h5>
                <p class="text-muted small mb-2">We usually respond within 24 hours.</p>
                <a href="mailto:support@<?= $_SERVER['HTTP_HOST'] ?>">support@<?= $_SERVER['HTTP_HOST'] ?></a>
            </div>
        </div>
        <div class="col-md-6">
            <div class="panel">
                <h5 style="font-weight:700"><i class="bi bi-question-circle"></i> FAQ</h5>
                <p class="mb-2"><strong>How do I create a short link?</strong><br><span class="text-muted small">Use the dashboard or the public API.</span></p>
                <p class="mb-0"><strong>Are guest links tracked?</strong><br><span class="text-muted small">Only signed-in users get analytics.</span></p>
            </div>
        </div>
    </div>
</div>
</body>
</html>