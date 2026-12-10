<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { http_response_code(403); echo json_encode(['error'=>'Unauthorized']); exit; }
$user_id = $_SESSION['user_id'];

$link_id = (int)($_GET['link_id'] ?? 0);
$period  = $_GET['period'] ?? 'daily';

$stmt = $pdo->prepare("SELECT id FROM short_links WHERE id = ? AND user_id = ?");
$stmt->execute([$link_id, $user_id]);
if (!$stmt->fetch()) { http_response_code(403); echo json_encode(['error'=>'Unauthorized']); exit; }

if ($period === 'weekly')  $groupBy = "DATE(DATE_SUB(clicked_at, INTERVAL WEEKDAY(clicked_at) DAY))";
elseif ($period === 'monthly') $groupBy = "DATE_FORMAT(clicked_at, '%Y-%m-01')";
else $groupBy = "DATE(clicked_at)";

$sql = "SELECT $groupBy as date, COUNT(*) as count FROM click_events WHERE link_id = ? GROUP BY $groupBy ORDER BY date ASC LIMIT 30";
$stmt = $pdo->prepare($sql);
$stmt->execute([$link_id]);
$data = $stmt->fetchAll();

echo json_encode([
    'labels' => array_column($data, 'date'),
    'counts' => array_map('intval', array_column($data, 'count')),
    'period' => $period,
]);