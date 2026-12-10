<?php
require_once 'auth.php';
require_once __DIR__ . '/../api_helper.php';

$data = api_request('/api/admin/users');
$users = $data['users'] ?? [];
$settings = api_request('/api/admin/settings');
$cpm = (float)($settings['cpm'] ?? 10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
    <script src="/zoom-lock.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #F8FAFC; color: #1E293B; }
        .card-modern { background: #fff; border-radius: 16px; padding: 24px; border: 1px solid #E2E8F0; box-shadow: 0 4px 20px rgba(0,0,0,0.02); }
        .table th { font-size: 12px; text-transform: uppercase; color: #64748B; border-bottom: 1px solid #E2E8F0; padding: 15px; }
        .table td { vertical-align: middle; padding: 15px; border-bottom: 1px solid #F1F5F9; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <h3 class="fw-bold mb-4">Manage Users</h3>
        <div class="card-modern">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>User</th><th>Views</th><th>Est. Earnings</th><th>UPI ID</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach($users as $u): $earned = ($u['total_views'] / 1000) * $cpm; ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($u['username']) ?></div>
                                <div class="text-muted small"><?= htmlspecialchars($u['email']) ?></div>
                            </td>
                            <td><?= number_format($u['total_views']) ?></td>
                            <td class="fw-bold text-success">$<?= number_format($earned, 4) ?></td>
                            <td><?= $u['upi_id'] ? htmlspecialchars($u['upi_id']) : '<span class="badge bg-secondary">Not Set</span>' ?></td>
                            <td><?= $u['profile_completed'] ? '<span class="badge bg-success">Verified</span>' : '<span class="badge bg-warning text-dark">Pending</span>' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>