<?php
// htdocs/proxy.php
require_once __DIR__ . '/config.php';

$endpoint = $_GET['endpoint'] ?? '';
if (!$endpoint) { http_response_code(400); die(json_encode(['status' => 'error', 'message' => 'Missing endpoint'])); }

$params = $_GET;
unset($params['endpoint']);
$queryString = http_build_query($params);
$url = API_BASE_URL . $endpoint . ($queryString ? '?' . $queryString : '');

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    curl_setopt($ch, CURLOPT_POST, true);
    $input = file_get_contents('php://input');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $input);
    $headers = [];
    if (isset($_SERVER['CONTENT_TYPE'])) $headers[] = 'Content-Type: ' . $_SERVER['CONTENT_TYPE'];
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
}

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

http_response_code($httpCode);
header('Content-Type: application/json');
echo $response;
?>