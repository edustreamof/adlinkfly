<?php
require_once __DIR__ . '/../config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['username'] === ADMIN_USERNAME && $_POST['password'] === ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: /admin/index.php'); exit;
    }
    $error = "Invalid credentials";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?= SITE_NAME ?></title>
    <script src="/zoom-lock.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%); }
        body{font-family:'Plus Jakarta Sans',sans-serif;background:#F8FAFC;min-height:100vh;display:flex;align-items:center;justify-content:center;}
        .card{background:#fff;border-radius:24px;padding:2.5rem;max-width:400px;width:100%;box-shadow:0 20px 40px rgba(0,0,0,0.08);}
        .form-control{border-radius:12px;padding:14px;margin-bottom:15px;border:1px solid #E2E8F0;background:#F8FAFC;}
        .btn-gradient{background:var(--gradient);color:#fff;border:none;border-radius:12px;padding:14px;font-weight:700;width:100%;}
    </style>
</head>
<body>
    <div class="card">
        <h4 class="text-center fw-bold mb-4">Admin Panel</h4>
        <?php if(!empty($error)): ?><div class="alert alert-danger py-2 text-center rounded-3"><?= $error ?></div><?php endif; ?>
        <form method="POST">
            <input type="text" name="username" class="form-control" placeholder="Username" required>
            <input type="password" name="password" class="form-control" placeholder="Password" required>
            <button type="submit" class="btn-gradient mt-3">Login</button>
        </form>
    </div>
</body>
</html>