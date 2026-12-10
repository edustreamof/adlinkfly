<?php 
require_once __DIR__ . '/config.php'; 
require_once __DIR__ . '/api_helper.php'; 

$stats = api_request("/api/global_stats");
$totalClicks = $stats['totalClicks'] ?? 0;
$totalLinks  = $stats['totalLinks'] ?? 0;
$totalUsers  = $stats['totalUsers'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> - Shorten & Earn</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="/zoom-lock.js"></script>
    
    <style>
        :root {
            --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%);
            --bg: #F8FAFC;
            --text-dark: #1E293B;
            --text-muted: #64748B;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text-dark); overflow-x: hidden; }
        
        /* Soft Background Gradients */
        .bg-blob { position: absolute; filter: blur(100px); z-index: -1; opacity: 0.4; }
        .blob-1 { top: -10%; left: -10%; width: 500px; height: 500px; background: #467FF8; border-radius: 50%; }
        .blob-2 { top: 20%; right: -10%; width: 400px; height: 400px; background: #15A393; border-radius: 50%; }

        /* Navbar */
        .navbar { padding: 15px 0; }
        .navbar-brand img { height: 40px; border-radius: 8px; }
        .navbar-brand span { font-size: 22px; font-weight: 800; color: var(--text-dark); letter-spacing: -0.5px; }
        
        .nav-link { color: var(--text-muted); font-weight: 600; font-size: 15px; margin: 0 10px; transition: 0.2s; }
        .nav-link:hover { color: var(--text-dark); }
        
        /* Buttons */
        .btn-gradient { background: var(--gradient); color: #fff; border: none; border-radius: 12px; padding: 12px 30px; font-weight: 700; font-size: 15px; transition: 0.3s; box-shadow: 0 4px 15px rgba(44, 207, 180, 0.3); }
        .btn-gradient:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(44, 207, 180, 0.4); color: #fff; }
        .btn-outline-custom { border: 2px solid #E2E8F0; color: var(--text-dark); border-radius: 12px; padding: 12px 30px; font-weight: 700; transition: 0.2s; background: #fff; }
        .btn-outline-custom:hover { border-color: #467FF8; color: #467FF8; }

        /* Hero */
        .hero { padding: 80px 0 60px; text-align: center; position: relative; }
        .hero h1 { font-size: 56px; font-weight: 800; line-height: 1.1; margin-bottom: 20px; letter-spacing: -1.5px; }
        .hero h1 span { background: var(--gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .hero p { font-size: 18px; color: var(--text-muted); max-width: 600px; margin: 0 auto 40px; }

        /* Shortener Box */
        .shortener-wrapper { max-width: 700px; margin: 0 auto; position: relative; z-index: 10; }
        .shortener-box { background: #fff; border-radius: 20px; padding: 10px; box-shadow: 0 20px 40px rgba(0,0,0,0.08); border: 1px solid #E2E8F0; display: flex; align-items: center; flex-direction: column; gap: 10px; }
        .shortener-box input { border: none; box-shadow: none; padding: 15px 20px; font-size: 16px; border-radius: 12px; width: 100%; background: #F8FAFC; }
        .shortener-box input:focus { outline: none; background: #fff; border: 1px solid #2CCFB4; }
        .shortener-box button { border-radius: 12px; padding: 15px 30px; width: 100%; }
        
        /* Desktop Shortener Adjustments */
        @media (min-width: 768px) {
            .shortener-box { flex-direction: row; padding: 8px; }
            .shortener-box input { background: transparent; }
            .shortener-box input:focus { border: none; }
            .shortener-box button { width: auto; }
        }
        
        /* Result Box */
        .result-box { display: none; background: #fff; border-radius: 12px; padding: 20px; margin-top: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); border-left: 4px solid #15A393; text-align: left; }
        .result-box.success { display: block; }
        .result-box.error { border-left-color: #EF4444; display: block; }

        /* Stats */
        .stats-grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 15px; margin-top: 50px; }
        .stat-card { background: #fff; border-radius: 16px; padding: 20px 30px; border: 1px solid #E2E8F0; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.02); flex: 1; min-width: 140px; }
        .stat-card h3 { font-size: 28px; font-weight: 800; margin: 0; color: var(--text-dark); }
        .stat-card p { margin: 5px 0 0; color: var(--text-muted); font-size: 13px; font-weight: 700; text-transform: uppercase; }

        /* Features */
        .features { padding: 80px 0; }
        .feature-card { background: #fff; border-radius: 20px; padding: 35px; height: 100%; border: 1px solid #E2E8F0; transition: 0.3s; }
        .feature-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.05); border-color: #2CCFB4; }
        .feature-icon { width: 60px; height: 60px; border-radius: 16px; background: rgba(70, 127, 248, 0.1); color: #467FF8; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 20px; }
        
        footer { border-top: 1px solid #E2E8F0; padding: 30px 0; color: var(--text-muted); background: #fff; }
        
        @media (max-width: 768px) {
            .hero h1 { font-size: 38px; }
            .hero p { font-size: 16px; }
        }
    </style>
</head>
<body>

    <div class="bg-blob blob-1"></div>
    <div class="bg-blob blob-2"></div>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="/">
                <img src="https://i.postimg.cc/GhRNqWnm/Screenshot-2026-1110-102717.png" alt="<?= SITE_NAME ?>">
                <span><?= SITE_NAME ?></span>
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu"><i class="bi bi-list fs-1"></i></button>
            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 mt-3 mt-lg-0">
                    <li class="nav-item"><a class="nav-link" href="/">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="/publisher-rates">Rates</a></li>
                    <li class="nav-item"><a class="nav-link" href="/privacy.php">Privacy</a></li>
                </ul>
                <div class="d-flex flex-column flex-lg-row gap-2 mt-3 mt-lg-0">
                    <a href="/login" class="btn btn-outline-custom text-center">Login</a>
                    <a href="/register" class="btn btn-gradient text-center">Get Started</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Shorten your links,<br><span>Maximize your earnings.</span></h1>
            <p>The smartest way to manage, track, and monetize your links. Join thousands of creators earning daily.</p>
            
            <div class="shortener-wrapper">
                <form id="shortenForm" class="shortener-box">
                    <i class="bi bi-link-45deg text-muted ms-3 fs-4 d-none d-md-block"></i>
                    <input type="url" id="urlInput" placeholder="Paste your long URL here..." required>
                    <button type="submit" class="btn btn-gradient" id="shortenBtn">Shorten Now</button>
                </form>
                <div id="resultBox" class="result-box"></div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?= number_format($totalClicks) ?></h3>
                    <p>Total Clicks</p>
                </div>
                <div class="stat-card">
                    <h3><?= number_format($totalLinks) ?></h3>
                    <p>Links Created</p>
                </div>
                <div class="stat-card">
                    <h3><?= number_format($totalUsers) ?></h3>
                    <p>Active Users</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="features">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-lightning-charge-fill"></i></div>
                        <h4 class="fw-bold mb-3">High CPM Rates</h4>
                        <p class="text-muted mb-0">Earn premium rates for every 1000 valid views on your shortened links. We offer some of the best rates in the industry.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-shield-check"></i></div>
                        <h4 class="fw-bold mb-3">Secure & Reliable</h4>
                        <p class="text-muted mb-0">Our infrastructure is built for speed and security. Your links are protected against bots and fraudulent clicks.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="bi bi-cash-coin"></i></div>
                        <h4 class="fw-bold mb-3">Instant Withdrawals</h4>
                        <p class="text-muted mb-0">Withdraw your earnings directly to your UPI or bank account. Fast, reliable, and with a low minimum threshold.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="text-center">
        <div class="container">
            <p class="mb-0">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('shortenForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const url = document.getElementById('urlInput').value.trim();
            const btn = document.getElementById('shortenBtn');
            const resultBox = document.getElementById('resultBox');
            
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
            resultBox.className = 'result-box';

            const fd = new FormData();
            fd.append('url', url);

            try {
                const res = await fetch('/proxy.php?endpoint=/guest-shorten', { method: 'POST', body: fd });
                const data = await res.json();
                
                if (data.status === 'success') {
                    resultBox.className = 'result-box success';
                    resultBox.innerHTML = `
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <small class="text-success fw-bold d-block mb-1">Link created successfully!</small>
                                <a href="${data.shortenedUrl}" target="_blank" class="fw-bold text-dark text-decoration-none fs-5">${data.shortenedUrl}</a>
                            </div>
                            <button class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText('${data.shortenedUrl}');this.innerHTML='Copied!'">Copy</button>
                        </div>`;
                    document.getElementById('urlInput').value = '';
                } else {
                    resultBox.className = 'result-box error';
                    resultBox.innerHTML = `<span class="text-danger fw-bold">Error:</span> ${data.message || 'Could not shorten URL.'}`;
                }
            } catch (err) {
                resultBox.className = 'result-box error';
                resultBox.innerHTML = `<span class="text-danger fw-bold">Error:</span> Network error. Try again.`;
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Shorten Now';
            }
        });
    </script>
</body>
</html>