<?php
require_once 'auth.php';
require_once __DIR__ . '/../api_helper.php';

if (isset($_GET['action'], $_GET['id'])) {
    $status = $_GET['action'] === 'approve' ? 'approved' : 'rejected';
    api_request('/api/admin/update_withdrawal', 'POST', ['id' => (int)$_GET['id'], 'status' => $status]);
    header('Location: /admin/withdrawals.php'); exit;
}

$data = api_request('/api/admin/withdrawals');
$withdrawals = $data['withdrawals'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Withdrawals</title>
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
        <h3 class="fw-bold mb-4">Withdrawal Requests</h3>
        <div class="card-modern">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>User</th><th>Amount</th><th>UPI / Address</th><th>Date</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach($withdrawals as $w): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($w['username']) ?></div>
                                <div class="text-muted small"><?= htmlspecialchars($w['email']) ?></div>
                            </td>
                            <td class="fw-bold text-success">$<?= number_format($w['amount'], 2) ?></td>
                            <td>
                                <div class="fw-bold small">UPI: <?= htmlspecialchars($w['upi_id']) ?></div>
                                <div class="text-muted small text-truncate" style="max-width: 200px;"><?= htmlspecialchars($w['address']) ?></div>
                            </td>
                            <td class="small"><?= date('M d, Y', strtotime($w['created_at'])) ?></td>
                            <td>
                                <?php if($w['status'] == 'pending'): ?><span class="badge bg-warning text-dark">Pending</span>
                                <?php elseif($w['status'] == 'approved'): ?><span class="badge bg-success">Approved</span>
                                <?php else: ?><span class="badge bg-danger">Rejected</span><?php endif; ?>
                            </td>
                            <td>
                                <?php if($w['status'] == 'pending'): ?>
                                    <a href="?action=approve&id=<?= $w['id'] ?>" class="btn btn-sm btn-success rounded-pill px-3">Approve</a>
                                    <a href="?action=reject&id=<?= $w['id'] ?>" class="btn btn-sm btn-danger rounded-pill px-3">Reject</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>