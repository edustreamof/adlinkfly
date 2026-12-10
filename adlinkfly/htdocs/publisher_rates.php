<?php 
require_once __DIR__ . '/config.php'; 

// Fetch the global CPM rate set in the admin panel
$cpm = (float)get_setting('cpm_rate', 10);
$min_withdraw = (float)get_setting('min_withdraw', 5);

// Country List based on your screenshot
$countries = [
    ['code' => 'gl', 'name' => 'Greenland', 'rate' => $cpm * 2], // Example: Higher rate for specific countries
    ['code' => 'us', 'name' => 'United States', 'rate' => $cpm * 1.2],
    ['code' => 'all', 'name' => 'Worldwide Deal (All Countries)', 'rate' => $cpm], // Global Rate
    ['code' => 'bd', 'name' => 'Bangladesh', 'rate' => $cpm],
    ['code' => 'br', 'name' => 'Brazil', 'rate' => $cpm],
    ['code' => 'ca', 'name' => 'Canada', 'rate' => $cpm],
    ['code' => 'fr', 'name' => 'France', 'rate' => $cpm],
    ['code' => 'de', 'name' => 'Germany', 'rate' => $cpm],
    ['code' => 'in', 'name' => 'India', 'rate' => $cpm],
    ['code' => 'np', 'name' => 'Nepal', 'rate' => $cpm],
    ['code' => 'sg', 'name' => 'Singapore', 'rate' => $cpm],
    ['code' => 'gb', 'name' => 'United Kingdom', 'rate' => $cpm],
    ['code' => 'pk', 'name' => 'Pakistan', 'rate' => $cpm * 0.9],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publisher Rates - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Flag Icons CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.0.0/css/flag-icons.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;800&family=Muli:wght@300;400&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #3b82f6;
            --text-dark: #1e293b;
            --text-muted: #64748b;
        }
        body { font-family: 'Muli', sans-serif; color: var(--text-dark); background: #f8fafc; }
        h1, h2, h3, h4, h5, h6, .navbar-brand { font-family: 'Montserrat', sans-serif; font-weight: 700; }
        
        /* Navbar */
        .navbar { padding: 15px 0; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .navbar-brand { font-size: 24px; color: #1e293b; display: flex; align-items: center; gap: 8px; }
        .navbar-brand i { color: var(--primary); font-size: 28px; }
        .nav-link { color: var(--text-muted); font-weight: 600; font-size: 14px; margin: 0 10px; transition: 0.2s; }
        .nav-link:hover, .nav-link.active { color: var(--primary); }
        .btn-nav { background: #fff; border: 2px solid var(--primary); color: var(--primary); border-radius: 8px; padding: 8px 24px; font-weight: 700; transition: 0.2s; }
        .btn-nav:hover { background: var(--primary); color: #fff; }

        /* Header */
        .page-header { background: linear-gradient(135deg, #f0f4f8 0%, #e0eafc 100%); padding: 60px 0; text-align: center; border-bottom: 1px solid #e2e8f0; }
        .page-header h1 { font-size: 36px; font-weight: 800; color: #0f172a; margin: 0; }

        /* Table */
        .table-container { background: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); padding: 30px; margin-top: -30px; position: relative; z-index: 10; }
        .table { margin-bottom: 0; }
        .table th { background: #f8fafc; color: var(--text-muted); font-weight: 700; font-size: 13px; text-transform: uppercase; padding: 15px; border-bottom: 2px solid #e2e8f0; }
        .table td { padding: 15px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; font-weight: 600; font-size: 14px; }
        .table tbody tr:hover { background: #f8fafc; }
        .fi { border-radius: 4px; margin-right: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .rate-val { color: #10b981; font-weight: 800; font-size: 15px; }
        
        /* Footer */
        footer { background: #fff; padding: 40px 0; border-top: 1px solid #e2e8f0; margin-top: 60px; }
        .footer-link { color: var(--text-muted); text-decoration: none; font-size: 13px; font-weight: 600; margin: 0 10px; }
        .footer-link:hover { color: var(--primary); }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="/"><i class="bi bi-link-45deg"></i> <?= SITE_NAME ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="/">Home</a></li>
                <li class="nav-item"><a class="nav-link active" href="/publisher-rates">Publisher Rates</a></li>
                <li class="nav-item"><a class="nav-link" href="#">Blog</a></li>
                <li class="nav-item"><a class="nav-link" href="/login">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="/privacy.php">Privacy Policy</a></li>
            </ul>
            <a href="/login" class="btn btn-nav">Dashboard</a>
        </div>
    </div>
</nav>

<!-- Header -->
<div class="page-header">
    <div class="container">
        <h1>Publisher Rates</h1>
        <p class="text-muted mt-2">Earnings per 1000 Views (CPM)</p>
    </div>
</div>

<!-- Table Section -->
<div class="container">
    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th rowspan="2" class="align-middle">Package Description / Country</th>
                        <th colspan="2" class="text-center" style="border-bottom: 1px solid #e2e8f0;">Earnings per 1000 Views (CPM)</th>
                    </tr>
                    <tr>
                        <th class="text-center">Desktop</th>
                        <th class="text-center">Mobile / Tablet</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($countries as $c): 
                        // For "all", use a globe icon, otherwise use the country flag
                        $flagHtml = ($c['code'] === 'all') 
                            ? '<i class="bi bi-globe2 fs-5 me-2 text-primary"></i>' 
                            : '<span class="fi fi-'.$c['code'].'"></span>';
                        
                        // Format the rate (if it's a whole number like 10.0, show $10.0000 for style)
                        $rateStr = number_format($c['rate'], 4);
                    ?>
                    <tr>
                        <td>
                            <?= $flagHtml ?>
                            <?= htmlspecialchars($c['name']) ?>
                        </td>
                        <td class="text-center rate-val">$<?= $rateStr ?></td>
                        <td class="text-center rate-val">$<?= $rateStr ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="mt-4 p-3 rounded text-center" style="background: #eff6ff; border: 1px solid #bfdbfe;">
            <p class="mb-0 text-primary fw-bold"><i class="bi bi-info-circle me-1"></i> Minimum Withdrawal Threshold: $<?= number_format($min_withdraw, 2) ?></p>
        </div>
    </div>
</div>

<!-- Footer -->
<footer>
    <div class="container text-center">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
            <p class="mb-0 text-muted small">Copyright &copy; <?= SITE_NAME ?> <?= date('Y') ?></p>
            <div class="mt-3 mt-md-0">
                <a href="/privacy.php" class="footer-link">Privacy Policy</a>
                <a href="/terms.php" class="footer-link">Terms of Use</a>
                <a href="#" class="footer-link">DMCA</a>
                <a href="#" class="footer-link">About Us</a>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="#" class="text-muted me-3"><i class="bi bi-facebook fs-5"></i></a>
                <a href="#" class="text-muted"><i class="bi bi-twitter fs-5"></i></a>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>