<?php
require_once 'config.php';
require_once 'api_helper.php';
if (!isset($_SESSION['user_id'])) { header('Location: /login'); exit; }
$user_id = $_SESSION['user_id'];
$current = 'statistics';

$stats = api_request("/api/user_stats?user_id=" . $user_id);
$totalViews = $stats['totalViews'] ?? 0;
$totalEarnings = $stats['totalEarnings'] ?? 0;
$cpm = $stats['cpm'] ?? 10;
$chartLabels = $stats['chartLabels'] ?? [];
$chartViews = $stats['chartViews'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistics - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%); --bg: #F8FAFC; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: #1E293B; }
        .main-wrapper { margin-left: 290px; padding: 30px; transition: 0.3s; }
        .mobile-toggle { display: none; background: none; border: none; font-size: 28px; color: #1E293B; cursor: pointer; padding: 0; margin-right: 15px; }
        .card-modern { background: #fff; border-radius: 16px; padding: 24px; border: 1px solid #E2E8F0; box-shadow: 0 4px 20px rgba(0,0,0,0.02); height: 100%; }
        .stat-box { background: #fff; border-radius: 16px; padding: 24px; border: 1px solid #E2E8F0; text-align: center; }
        .stat-box h6 { color: #64748B; font-size: 13px; font-weight: 700; text-transform: uppercase; margin-bottom: 8px; }
        .stat-box h3 { font-size: 28px; font-weight: 800; color: #467FF8; margin: 0; }
        .panel-header { margin-bottom: 20px; border-bottom: 1px solid #E2E8F0; padding-bottom: 15px; }
        .panel-header h5 { font-size: 16px; font-weight: 800; margin: 0; }
        .chart-container { position: relative; height: 350px; width: 100%; }
        @media(max-width: 992px) { .main-wrapper { margin-left: 0; padding: 20px; } .mobile-toggle { display: block; } }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-wrapper">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center">
            <button class="mobile-toggle" id="mobileToggleBtn"><i class="bi bi-list"></i></button>
            <h3 class="fw-bold mb-0">Analytics</h3>
        </div>
        <a href="/dashboard" class="btn btn-outline-secondary btn-sm rounded-pill fw-bold"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12 col-md-4"><div class="stat-box"><h6>Total Completed Views</h6><h3><?= number_format($totalViews) ?></h3></div></div>
        <div class="col-12 col-md-4"><div class="stat-box"><h6>Total Earnings</h6><h3 style="color: #15A393;">$<?= number_format($totalEarnings, 4) ?></h3></div></div>
        <div class="col-12 col-md-4"><div class="stat-box"><h6>Current CPM Rate</h6><h3>$<?= number_format($cpm, 2) ?></h3></div></div>
    </div>

    <div class="card-modern">
        <div class="panel-header"><h5><i class="bi bi-graph-up me-2" style="color: #467FF8;"></i> Daily Views (Last 30 Days)</h5></div>
        <div class="chart-container"><canvas id="largeChart"></canvas></div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const ctxLine = document.getElementById('largeChart').getContext('2d');
    let grad = ctxLine.createLinearGradient(0, 0, 0, 350);
    grad.addColorStop(0, 'rgba(70, 127, 248, 0.2)');
    grad.addColorStop(1, 'rgba(70, 127, 248, 0)');
    new Chart(ctxLine, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{ label: 'Completed Views', data: <?= json_encode($chartViews) ?>, borderColor: '#467FF8', backgroundColor: grad, borderWidth: 3, pointBackgroundColor: '#fff', pointBorderColor: '#467FF8', pointBorderWidth: 2, pointRadius: 4, fill: true, tension: 0.4 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { borderDash: [5, 5], color: '#E2E8F0' }, border: { display: false } }, x: { grid: { display: false }, border: { display: false } } } }
    });
</script>
</body>
</html>