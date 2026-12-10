<?php
require_once 'auth.php';
require_once __DIR__ . '/../api_helper.php';

$data = api_request('/api/admin/links');
$links = $data['links'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Links - <?= SITE_NAME ?></title>
    <script src="/zoom-lock.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #F8FAFC; color: #1E293B; }
        .card-modern { background: #fff; border-radius: 16px; padding: 24px; border: 1px solid #E2E8F0; box-shadow: 0 4px 20px rgba(0,0,0,0.02); }
        .table th { font-size: 12px; text-transform: uppercase; color: #64748B; border-bottom: 1px solid #E2E8F0; padding: 15px; }
        .table td { vertical-align: middle; padding: 15px; border-bottom: 1px solid #F1F5F9; }
        .badge-source { padding: 5px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
        .badge-source.manual { background: #E2E8F0; color: #475569; }
        .badge-source.api { background: #DBEAFE; color: #1E40AF; }
        .badge-source.guest { background: #FEF3C7; color: #92400E; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <h3 class="fw-bold mb-4">All Links</h3>
        <div class="card-modern">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Short URL</th><th>Destination</th><th>User</th><th>Source</th><th>Views</th></tr></thead>
                    <tbody>
                        <?php if(empty($links)): ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">No links created yet.</td></tr>
                        <?php else: ?>
                            <?php foreach($links as $l): ?>
                            <tr>
                                <td><a href="<?= SITE_URL . htmlspecialchars($l['alias']) ?>" target="_blank" class="text-decoration-none fw-bold" style="color: #467FF8;"><?= htmlspecialchars($l['alias']) ?></a></td>
                                <td class="text-truncate text-muted" style="max-width: 200px;"><?= htmlspecialchars($l['destination']) ?></td>
                                <td><?= $l['username'] ? htmlspecialchars($l['username']) : '<span class="text-muted fst-italic">Guest</span>' ?></td>
                                <td><span class="badge-source <?= htmlspecialchars($l['source']) ?>"><?= strtoupper(htmlspecialchars($l['source'])) ?></span></td>
                                <td class="fw-bold"><?= number_format($l['clicks']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>