<?php
require_once 'config.php';
require_once 'includes/token.php';
require_once 'includes/flow.php';
require_once 'includes/ads.php';

$token = $_GET['ly'] ?? '';
$data = verify_step_token($token);
if (!$data) { http_response_code(400); exit('Invalid or expired link.'); }

$session = get_session($pdo, $data['session_id']);
if (!$session) { http_response_code(400); exit('Session not found.'); }

// Must be final step token (total_steps + 1)
$expected_final = (int)$session['total_steps'] + 1;
if ($data['step'] !== $expected_final) { http_response_code(400); exit('Invalid step.'); }

// Fetch intermediate ads
$ads = get_ads_by_position($pdo, 'intermediate');
$bannerHtml = '';
$directLinks = [];
foreach ($ads as $ad) {
    if ($ad['type'] === 'banner') $bannerHtml .= $ad['code'];
    if ($ad['type'] === 'direct_link') $directLinks[] = $ad['url'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?> – Final Step</title>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 1rem; color: #1F2937;
        }
        .card {
            background: rgba(255,255,255,0.98);
            border-radius: 24px;
            padding: 2.5rem 2rem 2rem;
            max-width: 480px; width: 100%;
            text-align: center;
            box-shadow: 0 24px 80px rgba(0,0,0,0.25);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }
        .card::before {
            content: ''; position: absolute; top:0; left:0; right:0; height:4px;
            background: linear-gradient(90deg, #6C5CE7, #a29bfe, #6C5CE7);
            background-size: 200% 100%;
            animation: slide 3s linear infinite;
        }
        @keyframes slide { 0% { background-position: 0% 0; } 100% { background-position: 200% 0; } }
        .brand {
            font-size: 1.5rem; font-weight: 800; color: #1F2937;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            margin-bottom: 6px;
        }
        .brand .dot {
            width: 10px; height: 10px; border-radius: 50%;
            background: linear-gradient(135deg, #6C5CE7, #a29bfe);
        }
        .sub { color: #6B7280; font-size: 0.9rem; margin-bottom: 20px; }

        .timer-ring { position: relative; width: 130px; height: 130px; margin: 10px auto 18px; }
        .timer-ring svg { transform: rotate(-90deg); }
        .timer-num {
            position: absolute; inset: 0;
            display: flex; align-items: center; justify-content: center;
            font-size: 44px; font-weight: 800; color: #1F2937;
            font-feature-settings: 'tnum';
            transition: color 0.3s;
        }
        .timer-num.done { color: #10B981; }

        .status {
            font-size: 0.95rem; color: #4B5563;
            margin: 8px 0 16px; min-height: 24px; line-height: 1.4;
        }
        .status .hl { color: #6C5CE7; font-weight: 700; }

        .ts-wrap { display: flex; justify-content: center; margin: 10px 0 16px; min-height: 65px; }

        .ad-slot { margin: 16px 0; padding: 14px; background: #F9FAFB; border-radius: 12px; border: 1px dashed #E5E7EB; font-size: 0.75rem; color: #9CA3AF; }

        .btn-go {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 14px 44px;
            background: linear-gradient(135deg, #6C5CE7, #8b7bef);
            color: #fff; border: none; border-radius: 99px;
            font-weight: 700; font-size: 1rem;
            text-decoration: none;
            opacity: 0.45; cursor: not-allowed;
            pointer-events: none;
            transition: all 0.25s ease;
            box-shadow: 0 4px 14px rgba(108,92,231,0.25);
        }
        .btn-go.active {
            opacity: 1; cursor: pointer; pointer-events: auto;
        }
        .btn-go.active:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 32px rgba(108,92,231,0.4);
        }
        .footer {
            margin-top: 22px; padding-top: 16px;
            border-top: 1px solid #F3F4F6;
            font-size: 0.72rem; color: #9CA3AF;
        }
        .footer a { color: #6C5CE7; text-decoration: none; font-weight: 600; }

        @media (max-width: 480px) {
            .card { padding: 2rem 1.25rem 1.5rem; border-radius: 20px; }
            .timer-ring { width: 110px; height: 110px; }
            .timer-num { font-size: 38px; }
            .btn-go { padding: 12px 34px; font-size: 0.95rem; }
        }
    </style>
</head>
<body>
<div class="card">
    <div class="brand"><span class="dot"></span> <?= SITE_NAME ?></div>
    <div class="sub">Final step – almost there!</div>

    <div class="timer-ring">
        <svg width="130" height="130" viewBox="0 0 130 130">
            <circle cx="65" cy="65" r="58" stroke="#EEF0F6" stroke-width="8" fill="none"/>
            <circle id="ring" cx="65" cy="65" r="58" stroke="#6C5CE7" stroke-width="8" fill="none"
                    stroke-linecap="round" stroke-dasharray="364" stroke-dashoffset="0"/>
        </svg>
        <div class="timer-num" id="timer">10</div>
    </div>

    <div class="status" id="status">Please complete the security check.</div>

    <div class="ts-wrap" id="ts-wrap"></div>

    <?php if ($bannerHtml): ?>
        <div class="ad-slot"><?= $bannerHtml ?></div>
    <?php endif; ?>

    <a href="#" id="goBtn" class="btn-go">Go to destination →</a>

    <div class="footer">
        🔒 Protected by <a href="https://www.cloudflare.com/turnstile/" target="_blank">Cloudflare Turnstile</a>
    </div>
</div>

<script>
    const finalToken = <?= json_encode($token) ?>;
    const siteKey = <?= json_encode(TURNSTILE_SITE_KEY) ?>;
    const timerSeconds = <?= (int) STEP_TIMER_SECONDS ?>;
    const directLinks = <?= json_encode($directLinks) ?>;

    let countdown = timerSeconds;
    let timerDone = false;
    let tsToken = null;
    let destination = null;

    const timerEl = document.getElementById('timer');
    const ringEl = document.getElementById('ring');
    const statusEl = document.getElementById('status');
    const goBtn = document.getElementById('goBtn');

    // Render Turnstile
    function initTurnstile() {
        if (!window.turnstile) return setTimeout(initTurnstile, 200);
        const wrap = document.getElementById('ts-wrap');
        const div = document.createElement('div');
        wrap.appendChild(div);
        window.turnstile.render(div, {
            sitekey: siteKey,
            theme: 'light',
            callback: onTsSuccess,
            'error-callback': () => { statusEl.textContent = 'Turnstile error. Please refresh.'; }
        });
    }
    initTurnstile();

    function onTsSuccess(tok) {
        tsToken = tok;
        statusEl.innerHTML = '✅ Verified. <span class="hl">Starting timer…</span>';
        startTimer();
    }

    function startTimer() {
        countdown = timerSeconds;
        timerEl.textContent = countdown;
        const total = timerSeconds;
        const interval = setInterval(() => {
            countdown--;
            timerEl.textContent = Math.max(0, countdown);
            const pct = Math.max(0, countdown / total);
            ringEl.style.strokeDashoffset = (364 * (1 - pct)).toString();
            if (countdown <= 0) {
                clearInterval(interval);
                timerDone = true;
                timerEl.classList.add('done');
                statusEl.innerHTML = '✅ Ready! Click the button to proceed.';
                fetchDestination();
            }
        }, 1000);
    }

    async function fetchDestination() {
        statusEl.innerHTML = '⏳ Loading destination…';
        try {
            const res = await fetch('/get_destination.php?ly=' + encodeURIComponent(finalToken));
            const data = await res.json();
            if (data.status === 'success') {
                destination = data.destination;
                goBtn.href = destination;
                goBtn.classList.add('active');
                statusEl.innerHTML = '✅ Ready! Click the button to proceed.';
            } else {
                statusEl.innerHTML = '❌ ' + (data.message || 'Error loading destination.');
            }
        } catch {
            statusEl.innerHTML = '❌ Network error. Please refresh.';
        }
    }

    goBtn.addEventListener('click', function(e) {
        if (!this.classList.contains('active')) { e.preventDefault(); return false; }
        // Fire a direct link ad too
        if (directLinks.length) {
            const ad = directLinks[Math.floor(Math.random() * directLinks.length)];
            try { window.open(ad, '_blank', 'noopener,noreferrer'); } catch {}
        }
    });
</script>
</body>
</html>