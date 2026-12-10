<style>
    :root { --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%); }
    .sidebar { position: fixed; top: 20px; left: 20px; bottom: 20px; width: 250px; background: #fff; border-radius: 20px; padding: 24px 20px; z-index: 1000; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid #E2E8F0; }
    .brand { display: flex; align-items: center; gap: 10px; font-size: 20px; font-weight: 800; color: #1E293B; text-decoration: none; margin-bottom: 2rem; }
    .brand img { height: 35px; border-radius: 8px; }
    .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 12px; color: #64748B; font-weight: 600; text-decoration: none; margin-bottom: 5px; transition: 0.2s;}
    .nav-link:hover { background: #F1F5F9; color: #1E293B; }
    .nav-link.active { background: var(--gradient); color: #fff; box-shadow: 0 4px 15px rgba(44, 207, 180, 0.3); }
    .main-content { margin-left: 290px; padding: 30px; background: #F8FAFC; min-height: 100vh; }
    @media(max-width: 992px) { .sidebar { transform: translateX(-120%); } .main-content { margin-left: 0; padding: 15px; } }
</style>
<div class="sidebar">
    <a href="/admin/index.php" class="brand">
        <img src="https://i.postimg.cc/GhRNqWnm/Screenshot-2026-1110-102717.png" alt="Logo">
        <span>Admin Panel</span>
    </a>
    <nav class="nav flex-column">
        <a href="/admin/index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a href="/admin/users.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>"><i class="bi bi-people"></i> Users</a>
        <a href="/admin/links.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'links.php' ? 'active' : '' ?>"><i class="bi bi-link-45deg"></i> All Links</a>
        <a href="/admin/withdrawals.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'withdrawals.php' ? 'active' : '' ?>"><i class="bi bi-wallet2"></i> Withdrawals</a>
        <a href="/admin/settings.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : '' ?>"><i class="bi bi-gear"></i> Settings</a>
        <hr>
        <a href="/admin/logout.php" class="nav-link text-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </nav>
</div>