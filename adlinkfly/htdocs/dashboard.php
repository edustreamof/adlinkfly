<?php
require_once 'config.php';
require_once 'api_helper.php';
if (!isset($_SESSION['user_id'])) { header('Location: /login'); exit; }
$user_id = $_SESSION['user_id'];
$current = 'dashboard';

$stats = api_request("/api/user_stats?user_id=" . $user_id);
$totalViews = $stats['totalViews'] ?? 0;
$totalEarnings = $stats['totalEarnings'] ?? 0;
$todayViews = $stats['todayViews'] ?? 0;
$todayEarnings = $stats['todayEarnings'] ?? 0;
$cpm = $stats['cpm'] ?? 10;
$balance = $stats['balance'] ?? 0;
$chartLabels = $stats['chartLabels'] ?? [];
$chartViews = $stats['chartViews'] ?? [];
$topLinks = $stats['topLinks'] ?? [];
$apiKey = $stats['apiKey'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%); --bg: #F8FAFC; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: #1E293B; }
        .main-wrapper { margin-left: 290px; padding: 30px; transition: 0.3s; }
        .mobile-toggle { display: none; background: none; border: none; font-size: 28px; color: #1E293B; cursor: pointer; padding: 0; margin-right: 15px; }
        .card-modern { background: #fff; border-radius: 16px; padding: 24px; border: 1px solid #E2E8F0; box-shadow: 0 4px 20px rgba(0,0,0,0.02); height: 100%; transition: 0.2s; }
        .card-modern:hover { box-shadow: 0 8px 30px rgba(0,0,0,0.05); transform: translateY(-2px); }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 15px; }
        .icon-blue { background: rgba(70,127,248,0.1); color: #467FF8; }
        .icon-teal { background: rgba(21,163,147,0.1); color: #15A393; }
        .icon-orange { background: rgba(245,158,11,0.1); color: #F59E0B; }
        .stat-title { font-size: 13px; color: #64748B; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px; }
        .stat-value { font-size: 28px; font-weight: 800; margin: 0; color: #1E293B; }
        .shorten-input { border-radius: 12px; padding: 15px; border: 1px solid #E2E8F0; background: #F8FAFC; font-size: 15px; }
        .shorten-input:focus { border-color: #15A393; box-shadow: 0 0 0 4px rgba(21,163,147,0.1); background: #fff; }
        .btn-gradient { background: var(--gradient); color: #fff; border-radius: 12px; padding: 10px 24px; font-weight: 700; border: none; transition: 0.3s; }
        .btn-gradient:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(44,207,180,0.4); color: #fff; }
        .chart-container { position: relative; height: 300px; width: 100%; }
        .table th { font-size: 12px; text-transform: uppercase; color: #64748B; border-bottom: 1px solid #E2E8F0; padding: 15px; }
        .table td { vertical-align: middle; padding: 15px; border-bottom: 1px solid #F1F5F9; }
        @media(max-width: 992px) { .main-wrapper { margin-left: 0; padding: 20px; } .mobile-toggle { display: block; } }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-wrapper">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center">
            <button class="mobile-toggle" id="mobileToggleBtn"><i class="bi bi-list"></i></button>
            <h3 class="fw-bold mb-0">Overview</h3>
        </div>
        <div class="text-end">
            <span class="text-muted small fw-bold">Available Balance</span>
            <h4 class="fw-bold mb-0" style="color: #15A393;">$<?= number_format($balance, 4) ?></h4>
        </div>
    </div>

    <div class="card-modern mb-4" style="padding: 20px;">
        <form id="shortenForm" class="d-flex gap-2 flex-column flex-md-row">
            <input type="url" id="urlInput" class="form-control shorten-input" placeholder="Paste your long URL here..." required>
            <input type="text" id="aliasInput" class="form-control shorten-input" style="max-width: 200px;" placeholder="Custom alias (optional)">
            <button type="submit" class="btn btn-gradient" style="min-width: 150px;" id="shortenBtn">Shorten Link</button>
        </form>
        <div id="shortenResult" class="mt-3"></div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-6 col-md-3">
            <div class="card-modern">
                <div class="stat-icon icon-blue"><i class="bi bi-eye-fill"></i></div>
                <div class="stat-title">Total Views</div>
                <h2 class="stat-value"><?= number_format($totalViews) ?></h2>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-modern">
                <div class="stat-icon icon-teal"><i class="bi bi-wallet2"></i></div>
                <div class="stat-title">Total Earnings</div>
                <h2 class="stat-value">$<?= number_format($totalEarnings, 4) ?></h2>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-modern">
                <div class="stat-icon icon-orange"><i class="bi bi-graph-up-arrow"></i></div>
                <div class="stat-title">Avg CPM</div>
                <h2 class="stat-value">$<?= number_format($cpm, 2) ?></h2>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-modern">
                <div class="stat-icon icon-blue"><i class="bi bi-calendar-check"></i></div>
                <div class="stat-title">Views Today</div>
                <h2 class="stat-value"><?= number_format($todayViews) ?></h2>
            </div>
        </div>
    </div>

    <div class="card-modern mb-4">
        <h5 class="fw-bold mb-4">Last 30 Days Performance</h5>
        <div class="chart-container"><canvas id="viewsChart"></canvas></div>
    </div>

    <div class="card-modern">
        <h5 class="fw-bold mb-3">Top Performing Links</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Alias</th><th>Destination</th><th>Views</th><th>Earnings</th></tr></thead>
                <tbody>
                    <?php foreach($topLinks as $link): $linkEarnings = ($link['clicks'] / 1000) * $cpm; ?>
                    <tr>
                        <td><a href="<?= SITE_URL . $link['alias'] ?>" target="_blank" class="text-decoration-none fw-bold" style="color: #467FF8;"><?= htmlspecialchars($link['alias']) ?></a></td>
                        <td class="text-muted text-truncate" style="max-width: 250px;"><?= htmlspecialchars($link['destination']) ?></td>
                        <td class="fw-bold"><?= number_format($link['clicks']) ?></td>
                        <td class="fw-bold text-success">$<?= number_format($linkEarnings, 4) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($topLinks)): ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">No links created yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const ctx = document.getElementById('viewsChart').getContext('2d');
    let gradient = ctx.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(44, 207, 180, 0.2)');
    gradient.addColorStop(1, 'rgba(44, 207, 180, 0)');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{ label: 'Views', data: <?= json_encode($chartViews) ?>, borderColor: '#15A393', backgroundColor: gradient, borderWidth: 3, pointBackgroundColor: '#fff', pointBorderColor: '#15A393', pointBorderWidth: 2, pointRadius: 4, fill: true, tension: 0.4 }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { borderDash: [5, 5], color: '#E2E8F0' }, border: { display: false } }, x: { grid: { display: false }, border: { display: false } } } }
    });

    document.getElementById('shortenForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const url = document.getElementById('urlInput').value.trim();
        const alias = document.getElementById('aliasInput').value.trim();
        const resultBox = document.getElementById('shortenResult');
        const btn = document.getElementById('shortenBtn');
        const apiKey = <?= json_encode($apiKey) ?>;
        if (!apiKey) { resultBox.innerHTML = '<div class="alert alert-danger border-0 shadow-sm">You need an API key first. <a href="/tools">Generate one</a>.</div>'; return; }
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        let apiUrl = '/proxy.php?endpoint=/api&api=' + encodeURIComponent(apiKey) + '&url=' + encodeURIComponent(url);
        if (alias) apiUrl += '&alias=' + encodeURIComponent(alias);
        try {
            const res = await fetch(apiUrl); const data = await res.json();
            if (data.status === 'success') { 
                resultBox.innerHTML = '<div class="alert alert-success border-0 shadow-sm d-flex justify-content-between align-items-center"><span>✅ Shortened: <a href="' + data.shortenedUrl + '" target="_blank" class="fw-bold text-success">' + data.shortenedUrl + '</a></span><button class="btn btn-sm btn-light" onclick="navigator.clipboard.writeText(\'' + data.shortenedUrl + '\')">Copy</button></div>'; 
                setTimeout(() => location.reload(), 2500);
            } else { resultBox.innerHTML = '<div class="alert alert-danger border-0 shadow-sm">❌ ' + (data.message || 'Error') + '</div>'; }
        } catch { resultBox.innerHTML = '<div class="alert alert-danger border-0 shadow-sm">❌ Network error.</div>'; } finally { btn.disabled = false; btn.innerHTML = 'Shorten Link'; }
    });
</script>
</body>
</html>