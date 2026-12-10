<?php
require_once __DIR__ . '/config.php';
if (!isset($_SESSION['user_id'])) { header('Location: /login'); exit; }
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> – Referrals</title>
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
    <h1 class="mb-1">Referrals</h1>
    <p class="text-muted mb-4">Invite friends and earn rewards.</p>
    <div class="panel">
        <h5 style="font-weight:700">Your Referral Link</h5>
        <div class="input-group mt-2">
            <input type="text" class="form-control" readonly value="<?= SITE_URL ?>?ref=<?= (int)$_SESSION['user_id'] ?>" id="refLink">
            <button class="btn btn-primary" style="background:#6C5CE7;border:none;border-radius:0 10px 10px 0" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value);this.textContent='Copied!'">Copy</button>
        </div>
        <p class="text-muted mt-3 mb-0 small">Share this link — you earn credits when friends sign up and shorten links.</p>
    </div>
</div>
</body>
</html>