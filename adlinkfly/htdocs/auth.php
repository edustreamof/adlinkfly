<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api_helper.php';

function showAuth($mode = 'login', $error = '') {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= SITE_NAME ?> – <?= ucfirst($mode) ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <style>
            :root { --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%); }
            body{font-family:'Plus Jakarta Sans',sans-serif;background:#F8FAFC;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1rem;overflow:hidden}
            
            .bg-blob { position: absolute; filter: blur(100px); z-index: -1; opacity: 0.4; }
            .blob-1 { top: -10%; left: -10%; width: 500px; height: 500px; background: #467FF8; border-radius: 50%; }
            .blob-2 { bottom: -10%; right: -10%; width: 400px; height: 400px; background: #15A393; border-radius: 50%; }

            .auth-card{background:rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); border: 1px solid #fff; border-radius:24px;padding:2.5rem 2rem;max-width:420px;width:100%;box-shadow:0 20px 40px rgba(0,0,0,0.08); position:relative; z-index:10;}
            .brand-logo-wrap { display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 2rem; }
            .brand-logo-wrap img { height: 45px; border-radius: 10px; }
            .brand-logo-wrap span { font-size: 24px; font-weight: 800; color: #1E293B; letter-spacing: -0.5px; }
            
            .form-control{padding:14px 16px;border-radius:12px;border:1px solid #E2E8F0;font-size:15px;background:#F8FAFC; margin-bottom: 15px;}
            .form-control:focus{border-color:#2CCFB4;box-shadow:0 0 0 4px rgba(44,207,180,0.1); background:#fff;}
            .btn-gradient{background:var(--gradient);color:#fff;border:none;border-radius:12px;padding:14px;font-weight:700;width:100%; transition:0.3s; box-shadow:0 4px 15px rgba(44,207,180,0.3);}
            .btn-gradient:hover{transform:translateY(-2px); box-shadow:0 8px 25px rgba(44,207,180,0.4); color:#fff;}
            .error{background:#FEE2E2;color:#991B1B;padding:.8rem 1rem;border-radius:12px;font-size:.85rem;margin-bottom:1.5rem;text-align:center; border:1px solid #F87171;}
            .auth-link { color: #467FF8; text-decoration: none; font-weight: 600; }
            .auth-link:hover { color: #15A393; }
        </style>
    </head>
    <body>
        <div class="bg-blob blob-1"></div>
        <div class="bg-blob blob-2"></div>

        <div class="auth-card">
            <div class="brand-logo-wrap">
                <img src="https://i.postimg.cc/GhRNqWnm/Screenshot-2026-1110-102717.png" alt="<?= SITE_NAME ?>">
                <span><?= SITE_NAME ?></span>
            </div>
            <h5 class="text-center fw-bold mb-1"><?= $mode === 'login' ? 'Welcome Back' : 'Create an Account' ?></h5>
            <p class="text-center text-muted small mb-4"><?= $mode === 'login' ? 'Sign in to access your dashboard.' : 'Join us today and start earning.' ?></p>
            
            <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            
            <form method="POST" action="/<?= $mode === 'login' ? 'login' : 'register' ?>">
                <?php if($mode === 'register'): ?>
                    <input type="text" name="username" class="form-control" placeholder="Username" required>
                <?php endif; ?>
                <input type="email" name="email" class="form-control" placeholder="Email address" required>
                <input type="password" name="password" class="form-control" placeholder="Password" required>
                <button type="submit" class="btn-gradient mt-3"><?= $mode === 'login' ? 'Sign In' : 'Sign Up' ?></button>
            </form>
            
            <div class="text-center mt-4 small text-muted">
                <?php if($mode === 'login'): ?>
                    Don't have an account? <a href="/register" class="auth-link">Sign Up</a>
                <?php else: ?>
                    Already have an account? <a href="/login" class="auth-link">Sign In</a>
                <?php endif; ?>
            </div>
        </div>
    </body>
    </html>
    <?php
}

$path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
if ($path === 'signup') $path = 'register';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($path === 'login') {
        $res = api_request("/api/login", "POST", ['email' => $_POST['email'], 'password' => $_POST['password']]);
        if (($res['status'] ?? '') === 'success') { $_SESSION['user_id'] = $res['user_id']; header('Location: /dashboard'); exit; }
        showAuth('login', $res['message'] ?? 'Invalid credentials.');
    } else {
        $res = api_request("/api/register", "POST", ['username' => $_POST['username'], 'email' => $_POST['email'], 'password' => $_POST['password']]);
        if (($res['status'] ?? '') === 'success') { $_SESSION['user_id'] = $res['user_id']; header('Location: /dashboard'); exit; }
        showAuth('register', $res['message'] ?? 'Registration failed.');
    }
    exit;
}

if ($path === 'register') showAuth('register'); else showAuth('login');
?>