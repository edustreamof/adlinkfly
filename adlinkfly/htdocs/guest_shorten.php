<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

$url = trim($_POST['url'] ?? '');
$alias = trim($_POST['alias'] ?? '');
$token = $_POST['cf-turnstile-response'] ?? '';

if (!$token) { echo json_encode(['status'=>'error','message'=>'Missing Turnstile token','shortenedUrl'=>null]); exit; }
if (!filter_var($url, FILTER_VALIDATE_URL)) { echo json_encode(['status'=>'error','message'=>'Invalid URL','shortenedUrl'=>null]); exit; }

// Verify Turnstile
$ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['secret' => TURNSTILE_SECRET_KEY, 'response' => $token]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 6,
]);
$res = json_decode(curl_exec($ch), true);
curl_close($ch);
if (empty($res['success'])) { echo json_encode(['status'=>'error','message'=>'Security check failed','shortenedUrl'=>null]); exit; }

// Alias check
if ($alias !== '') {
    if (!preg_match('/^[a-zA-Z0-9_-]{1,50}$/', $alias)) {
        echo json_encode(['status'=>'error','message'=>'Invalid alias format','shortenedUrl'=>null]); exit;
    }
    $c = $pdo->prepare("SELECT id FROM short_links WHERE alias = ?");
    $c->execute([$alias]);
    if ($c->fetch()) { echo json_encode(['status'=>'error','message'=>'Alias already taken','shortenedUrl'=>null]); exit; }
} else {
    do {
        $alias = substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6);
        $c = $pdo->prepare("SELECT id FROM short_links WHERE alias = ?");
        $c->execute([$alias]);
    } while ($c->fetch());
}

try {
    $stmt = $pdo->prepare("INSERT INTO short_links (user_id, alias, destination, source) VALUES (NULL, ?, ?, 'guest')");
    $stmt->execute([$alias, $url]);
    echo json_encode(['status'=>'success','message'=>'','shortenedUrl' => SITE_URL . $alias]);
} catch (PDOException $e) {
    echo json_encode(['status'=>'error','message'=>'Database error','shortenedUrl'=>null]);
}