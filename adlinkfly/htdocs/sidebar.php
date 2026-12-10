<?php
require_once __DIR__ . '/api_helper.php';
$current_page = isset($current) ? $current : basename($_SERVER['PHP_SELF'], '.php');

$sidebar_balance = 0;
if (isset($_SESSION['user_id'])) {
    $stats = api_request("/api/user_stats?user_id=" . $_SESSION['user_id']);
    $sidebar_balance = $stats['balance'] ?? 0;
}
?>
<style>
    :root { --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%); }
    .sidebar { position: fixed; top: 20px; left: 20px; bottom: 20px; width: 260px; background: #fff; border-radius: 20px; padding: 24px 20px; display: flex; flex-direction: column; z-index: 1050; transition: 0.3s; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid #E2E8F0;}
    
    .sidebar-brand { display: flex; align-items: center; gap: 10px; margin-bottom: 2rem; padding-left: 10px; text-decoration: none; }
    .sidebar-brand img { height: 38px; border-radius: 8px; }
    .sidebar-brand span { font-size: 20px; font-weight: 800; color: #1E293B; letter-spacing: -0.5px; }
    
    .balance-box { background: #F8FAFC; border-radius: 12px; padding: 15px; text-align: center; margin-bottom: 2rem; border: 1px solid #E2E8F0; }
    .balance-box small { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #64748B; font-weight: 700; }
    .balance-box h4 { margin: 5px 0 0; font-weight: 800; color: #15A393; }

    .nav-item { margin-bottom: 5px; }
    .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 12px; color: #64748B; font-size: 14px; font-weight: 600; text-decoration: none; transition: 0.2s; }
    .nav-link i { font-size: 18px; }
    .nav-link:hover { background: #F1F5F9; color: #1E293B; }
    .nav-link.active { background: var(--gradient); color: #fff; box-shadow: 0 4px 15px rgba(44, 207, 180, 0.3); }
    
    .divider { height: 1px; background: #E2E8F0; margin: 15px 0; }
    .logout-btn { color: #EF4444; margin-top: auto; }
    .logout-btn:hover { background: #FEE2E2; color: #DC2626; }

    @media (max-width: 992px) {
        .sidebar { transform: translateX(-120%); top: 0; left: 0; bottom: 0; border-radius: 0; width: 280px; padding-top: 30px; }
        .sidebar.open { transform: translateX(0); }
    }
</style>

<div class="sidebar-overlay" id="sidebarOverlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.4); z-index:1040; backdrop-filter:blur(2px);"></div>

<aside class="sidebar" id="sidebar">
    <a href="/" class="sidebar-brand">
        <img src="https://i.postimg.cc/GhRNqWnm/Screenshot-2026-1110-102717.png" alt="<?= SITE_NAME ?>">
        <span><?= SITE_NAME ?></span>
    </a>

    <div class="balance-box">
        <small>Available Balance</small>
        <h4>$<?= number_format($sidebar_balance, 4) ?></h4>
    </div>

    <nav class="nav flex-column">
        <div class="nav-item"><a href="/dashboard" class="nav-link <?= ($current_page === 'dashboard') ? 'active' : '' ?>"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a></div>
        <div class="nav-item"><a href="/statistics" class="nav-link <?= ($current_page === 'statistics') ? 'active' : '' ?>"><i class="bi bi-bar-chart-fill"></i> Analytics</a></div>
        <div class="nav-item"><a href="/manage-links" class="nav-link <?= ($current_page === 'manage-links' || $current_page === 'manage_links') ? 'active' : '' ?>"><i class="bi bi-link-45deg"></i> Manage Links</a></div>
        <div class="nav-item"><a href="/withdraw" class="nav-link <?= ($current_page === 'withdraw') ? 'active' : '' ?>"><i class="bi bi-wallet2"></i> Withdraw</a></div>
        
        <div class="divider"></div>
        
        <div class="nav-item"><a href="/tools" class="nav-link <?= ($current_page === 'tools') ? 'active' : '' ?>"><i class="bi bi-code-slash"></i> API Tools</a></div>
        <div class="nav-item"><a href="/profile" class="nav-link <?= ($current_page === 'profile') ? 'active' : '' ?>"><i class="bi bi-person"></i> Profile Settings</a></div>
    </nav>

    <a href="/logout" class="nav-link logout-btn mt-auto"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
</aside>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const toggleBtn = document.getElementById('mobileToggleBtn');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function() { 
                sidebar.classList.add('open'); 
                overlay.style.display = 'block'; 
            });
        }
        if (overlay) {
            overlay.addEventListener('click', function() { 
                sidebar.classList.remove('open'); 
                overlay.style.display = 'none'; 
            });
        }
    });
</script>