<?php
require_once 'auth.php';
require_once __DIR__ . '/../api_helper.php';

$stats = api_request('/api/admin/stats');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <script src="/zoom-lock.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #F8FAFC; color: #1E293B; }
        .card-modern { background: #fff; border-radius: 16px; padding: 24px; border: 1px solid #E2E8F0; box-shadow: 0 4px 20px rgba(0,0,0,0.02); height: 100%; }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 15px; }
        .icon-blue { background: rgba(70,127,248,0.1); color: #467FF8; }
        .icon-teal { background: rgba(21,163,147,0.1); color: #15A393; }
        .icon-orange { background: rgba(245,158,11,0.1); color: #F59E0B; }
        .icon-red { background: rgba(239,68,68,0.1); color: #EF4444; }
        .stat-title { font-size: 13px; color: #64748B; font-weight: 700; text-transform: uppercase; }
        .stat-value { font-size: 28px; font-weight: 800; margin: 0; color: #1E293B; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <h3 class="fw-bold mb-4">Overview</h3>
        <div class="row g-4">
            <div class="col-md-3">
                <div class="card-modern">
                    <div class="stat-icon icon-blue"><i class="bi bi-people-fill"></i></div>
                    <div class="stat-title">Total Users</div>
                    <h2 class="stat-value"><?= number_format($stats['totalUsers'] ?? 0) ?></h2>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-modern">
                    <div class="stat-icon icon-teal"><i class="bi bi-link-45deg"></i></div>
                    <div class="stat-title">Total Links</div>
                    <h2 class="stat-value"><?= number_format($stats['totalLinks'] ?? 0) ?></h2>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-modern">
                    <div class="stat-icon icon-orange"><i class="bi bi-eye-fill"></i></div>
                    <div class="stat-title">Total Views</div>
                    <h2 class="stat-value"><?= number_format($stats['totalViews'] ?? 0) ?></h2>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card-modern">
                    <div class="stat-icon icon-red"><i class="bi bi-cash-stack"></i></div>
                    <div class="stat-title">Pending Payouts</div>
                    <h2 class="stat-value"><?= number_format($stats['pendingWithdrawals'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
    </div>
</body>
</html>