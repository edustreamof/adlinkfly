<?php
require_once __DIR__ . '/config.php';
if (!isset($_SESSION['user_id'])) { header('Location: /login'); exit; }
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> – Preferences</title>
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
    <h1 class="mb-1">Preferences</h1>
    <p class="text-muted mb-4">Customize your experience</p>
    <div class="panel">
        <h5 style="font-weight:700">Notifications</h5>
        <div class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" id="p1" checked><label class="form-check-label" for="p1">Email me when a link gets its first click</label></div>
        <div class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" id="p2" checked><label class="form-check-label" for="p2">Weekly summary report</label></div>
        <div class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" id="p3"><label class="form-check-label" for="p3">Product updates and announcements</label></div>
    </div>
</div>
</body>
</html>