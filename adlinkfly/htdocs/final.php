<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api_helper.php';

$path  = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$parts = explode('/', $path);
$code  = end($parts);
$data = $_GET['data'] ?? '';
$valid = false;
$dest  = '';

if (!empty($data)) {
    $parts_data = explode('.', $data);
    if (count($parts_data) === 2) {
        list($b64, $sig) = $parts_data;
        if (hash_equals(hash_hmac('sha256', $b64, WP_INTAKE_SECRET), $sig)) {
            $payload = base64_decode(strtr($b64, '-_', '+/'));
            $fields  = explode('|', $payload);
            if (count($fields) === 4) {
                $p_code = $fields[0];
                $p_time = (int)$fields[1];
                if ($p_code === $code && (time() - $p_time) < 7200) { $valid = true; }
            }
        }
    }
}

if ($valid) {
    $result = api_request('/api/log_completed_click', 'POST', ['code' => $code, 'token' => $data]);
    if (!empty($result['destination'])) { $dest = $result['destination']; }
}
if (!$dest) { http_response_code(403); die("<h1 style='text-align:center; margin-top:50px; font-family:sans-serif;'>Invalid or expired link.</h1>"); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> - Your link is almost ready</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <style>
        :root { --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%); --bg: #F8FAFC; --success: #10B981; }
        body { background: var(--bg); font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh; color: #1E293B; overflow-x: hidden;}
        
        /* Background Blobs */
        .bg-blob { position: absolute; filter: blur(100px); z-index: -1; opacity: 0.4; }
        .blob-1 { top: -10%; left: -10%; width: 500px; height: 500px; background: #467FF8; border-radius: 50%; }
        .blob-2 { bottom: -10%; right: -10%; width: 400px; height: 400px; background: #15A393; border-radius: 50%; }

        .navbar { padding: 20px 0; }
        .navbar-brand { display: flex; align-items: center; gap: 10px; text-decoration: none; }
        .navbar-brand img { height: 40px; border-radius: 8px; }
        .navbar-brand span { font-size: 22px; font-weight: 800; color: #1E293B; }
        
        .main-container { flex: 1; display: flex; align-items: center; justify-content: center; padding: 20px 15px; }
        .box-main { background: #fff; border-radius: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.08); border: 1px solid #E2E8F0; padding: 40px 30px; max-width: 480px; width: 100%; text-align: center; position: relative; z-index: 10;}
        
        .telegram-section { margin-bottom: 30px; }
        .telegram-section h5 { font-size: 16px; font-weight: 700; margin-bottom: 15px; line-height: 1.4; }
        .text-red { color: #EF4444; font-weight: 800; }
        .telegram-image { width: 100%; max-width: 380px; border-radius: 12px; box-shadow: 0 8px 20px rgba(0,0,0,0.1); margin-bottom: 15px; }
        .telegram-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; background: #229ED9; color: #fff; text-decoration: none; padding: 14px 20px; border-radius: 12px; font-weight: 700; width: 100%; transition: 0.3s; }
        .telegram-btn:hover { background: #1A85B8; color: #fff; transform: translateY(-2px); }
        
        .timer-wrapper { margin: 25px 0; }
        .timer-circle { width: 110px; height: 110px; border-radius: 50%; background: #F8FAFC; border: 5px solid #467FF8; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; font-size: 38px; font-weight: 800; color: #1E293B; transition: all 0.3s ease; }
        .timer-circle.done { border-color: var(--success); color: var(--success); }
        .timer-text { font-size: 14px; color: #64748B; font-weight: 700; text-transform: uppercase; }
        
        #ts-wrapper { display: flex; justify-content: center; margin: 20px 0; min-height: 65px; }
        
        .btn-get-link { background: var(--gradient); color: #fff; border: none; font-size: 18px; font-weight: 800; padding: 16px 40px; border-radius: 12px; width: 100%; transition: 0.3s; opacity: 0.5; cursor: not-allowed; pointer-events: none; box-shadow: 0 4px 15px rgba(44, 207, 180, 0.3); }
        .btn-get-link.active { opacity: 1; cursor: pointer; pointer-events: auto; }
        .btn-get-link.active:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(44, 207, 180, 0.5); color: #fff;}
        
        footer { border-top: 1px solid #E2E8F0; padding: 20px 0; text-align: center; font-size: 13px; color: #64748B; background: #fff; }
    </style>
</head>
<body>
    <div class="bg-blob blob-1"></div>
    <div class="bg-blob blob-2"></div>

    <nav class="navbar">
        <div class="container justify-content-center">
            <a class="navbar-brand" href="/">
                <img src="https://i.postimg.cc/GhRNqWnm/Screenshot-2026-1110-102717.png" alt="<?= SITE_NAME ?>">
                <span><?= SITE_NAME ?></span>
            </a>
        </div>
    </nav>

    <div class="main-container">
        <div class="box-main">
            <div class="telegram-section">
                <h5>⏬ Join Our Telegram Channel to <span class="text-red">Get Link.</span> ⏬</h5>
                <img src="https://ik.imagekit.io/ipmlibrary/linkly.png" alt="Join Telegram" class="telegram-image">
                <a class="telegram-btn" href="https://t.me/YourChannelLink" target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-telegram fs-5"></i> Join Our Telegram Channel
                </a>
            </div>

            <h4 style="font-weight: 800; margin-bottom: 20px;">Your link is almost ready.</h4>

            <div class="timer-wrapper">
                <div class="timer-circle" id="timerCircle"><span id="timerDisplay">10</span></div>
                <div class="timer-text">Please wait...</div>
            </div>

            <div id="ts-wrapper"></div>

            <a href="#" id="getLinkBtn" class="btn-get-link" data-url="<?= htmlspecialchars($dest) ?>">Please wait...</a>
        </div>
    </div>

    <footer>
        <div class="container">Copyright &copy; <?= SITE_NAME ?> <?= date('Y') ?>. All rights reserved.</div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const timerDisplay = document.getElementById('timerDisplay');
            const timerCircle = document.getElementById('timerCircle');
            const getLinkBtn = document.getElementById('getLinkBtn');
            const tsWrapper = document.getElementById('ts-wrapper');
            let countdown = 10, timerDone = false, turnstilePassed = false;
            let destinationUrl = getLinkBtn.getAttribute('data-url');

            if (window.turnstile) {
                window.turnstile.render('#ts-wrapper', {
                    sitekey: '<?= TURNSTILE_SITE_KEY ?>',
                    theme: 'light',
                    callback: function(token) { turnstilePassed = true; checkReady(); }
                });
            } else { turnstilePassed = true; checkReady(); }

            const interval = setInterval(() => {
                countdown--; timerDisplay.textContent = countdown;
                if (countdown <= 0) {
                    clearInterval(interval); timerDisplay.textContent = '0';
                    timerCircle.classList.add('done'); timerDone = true; checkReady();
                }
            }, 1000);

            function checkReady() {
                if (timerDone && turnstilePassed) {
                    getLinkBtn.textContent = 'Get Link';
                    getLinkBtn.classList.add('active');
                } else if (timerDone && !turnstilePassed) {
                    getLinkBtn.textContent = 'Complete Security Check';
                }
            }

            getLinkBtn.addEventListener('click', function(e) {
                e.preventDefault();
                if (!this.classList.contains('active')) return;
                const adUrl = '';
                try { window.open(adUrl, '_blank', 'noopener,noreferrer'); } catch (err) {}
                window.location.href = destinationUrl;
            });
        });
    </script>
</body>
</html>