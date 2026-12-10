<?php
require_once __DIR__ . '/config.php';
if (!isset($_SESSION['user_id'])) { header('Location: /login'); exit; }
$stmt = $pdo->prepare("SELECT username, email, created_at FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$u = $stmt->fetch();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> – Settings</title>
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
    <h1 class="mb-1">Settings</h1>
    <p class="text-muted mb-4">Manage your account</p>
    <div class="panel">
        <h5 style="font-weight:700">Account</h5>
        <div class="mt-3"><strong>Username:</strong> <?= htmlspecialchars($u['username'] ?? '') ?></div>
        <div class="mt-2"><strong>Email:</strong> <?= htmlspecialchars($u['email'] ?? '') ?></div>
        <div class="mt-2 mb-3"><strong>Member since:</strong> <?= isset($u['created_at']) ? date('F d, Y', strtotime($u['created_at'])) : '—' ?></div>
        <hr>
        <h5 style="font-weight:700">Danger Zone</h5>
        <p class="text-muted small">Deleting your account is permanent and removes all your links.</p>
        <button class="btn btn-outline-danger" onclick="alert('Contact support to delete your account.')">Delete Account</button>
    </div>
</div>
</body>
</html>