<?php
require_once 'auth.php';
require_once __DIR__ . '/../api_helper.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $res = api_request('/api/admin/update_settings', 'POST', [
        'cpm' => $_POST['cpm'],
        'min_withdraw' => $_POST['min_withdraw']
    ]);
    if (($res['status'] ?? '') === 'success') {
        $msg = "<div class='alert alert-success rounded-3'>Settings saved successfully!</div>";
    } else {
        $msg = "<div class='alert alert-danger rounded-3'>Error saving settings. API might be offline.</div>";
    }
}

// Fetch Settings with fallback in case the API is sleeping
$settings = api_request('/api/admin/settings');
$cpm = $settings['cpm'] ?? '10.00';
$min = $settings['min_withdraw'] ?? '5.00';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform Settings - <?= SITE_NAME ?></title>
    <script src="/zoom-lock.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%); }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #F8FAFC; color: #1E293B; }
        .card-modern { background: #fff; border-radius: 16px; padding: 30px; border: 1px solid #E2E8F0; box-shadow: 0 4px 20px rgba(0,0,0,0.02); }
        .form-control { border-radius: 12px; padding: 14px; border: 1px solid #E2E8F0; background: #F8FAFC; }
        .form-control:focus { border-color: #15A393; box-shadow: 0 0 0 4px rgba(21,163,147,0.1); }
        .btn-gradient { background: var(--gradient); color: #fff; border-radius: 12px; padding: 12px 30px; font-weight: 700; border: none; transition: 0.3s; }
        .btn-gradient:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(44,207,180,0.4); color: #fff; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <h3 class="fw-bold mb-4">Platform Settings</h3>
        
        <div class="card-modern" style="max-width: 600px;">
            <?= $msg ?>
            <form method="POST">
                <div class="mb-4">
                    <label class="form-label fw-bold">Global CPM Rate ($ per 1000 views)</label>
                    <input type="number" step="0.01" name="cpm" class="form-control" value="<?= htmlspecialchars($cpm) ?>" required>
                    <div class="form-text">Users will earn this amount for every 1000 completed views.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold">Minimum Withdrawal Amount ($)</label>
                    <input type="number" step="0.01" name="min_withdraw" class="form-control" value="<?= htmlspecialchars($min) ?>" required>
                    <div class="form-text">The lowest amount a user can request to withdraw.</div>
                </div>
                <button type="submit" class="btn btn-gradient">Save Settings</button>
            </form>
        </div>
    </div>
</body>
</html>