<?php
require_once 'config.php';
require_once 'api_helper.php';
if (!isset($_SESSION['user_id'])) { header('Location: /login'); exit; }
$user_id = $_SESSION['user_id'];
$current = 'withdraw';

$stats = api_request("/api/user_stats?user_id=" . $user_id);
$balance = $stats['balance'] ?? 0;
$min_withdraw = $stats['min_withdraw'] ?? 5;
$profile_completed = $stats['profile_completed'] ?? 0;

$historyData = api_request("/api/withdraw_history?user_id=" . $user_id);
$history = $historyData['history'] ?? [];

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)$_POST['amount'];
    if (!$profile_completed) {
        $msg = "<div class='alert alert-danger border-0 shadow-sm'>Please <a href='/profile' class='alert-link'>complete your profile</a> first.</div>";
    } elseif ($amount < $min_withdraw) {
        $msg = "<div class='alert alert-danger border-0 shadow-sm'>Minimum withdrawal is $$min_withdraw.</div>";
    } elseif ($amount > $balance) {
        $msg = "<div class='alert alert-danger border-0 shadow-sm'>Insufficient balance.</div>";
    } else {
        $result = api_request("/api/request_withdrawal", "POST", ['user_id' => $user_id, 'amount' => $amount]);
        if (($result['status'] ?? '') === 'success') {
            $msg = "<div class='alert alert-success border-0 shadow-sm'>Withdrawal requested successfully! Please wait for admin approval.</div>";
            $balance -= $amount;
            $historyData = api_request("/api/withdraw_history?user_id=" . $user_id);
            $history = $historyData['history'] ?? [];
        } else {
            $msg = "<div class='alert alert-danger border-0 shadow-sm'>" . ($result['message'] ?? 'Error') . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdraw - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%); --bg: #F8FAFC; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: #1E293B; }
        .main-wrapper { margin-left: 290px; padding: 30px; transition: 0.3s; }
        .mobile-toggle { display: none; background: none; border: none; font-size: 28px; color: #1E293B; cursor: pointer; padding: 0; margin-right: 15px; }
        .card-modern { background: #fff; border-radius: 16px; padding: 24px; border: 1px solid #E2E8F0; box-shadow: 0 4px 20px rgba(0,0,0,0.02); }
        .form-control { border-radius: 12px; padding: 14px; border: 1px solid #E2E8F0; background: #F8FAFC; font-size: 15px; }
        .form-control:focus { border-color: #15A393; box-shadow: 0 0 0 4px rgba(21,163,147,0.1); background: #fff; }
        .btn-gradient { background: var(--gradient); color: #fff; border-radius: 12px; padding: 14px; font-weight: 700; border: none; width: 100%; transition: 0.3s; }
        .btn-gradient:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(44,207,180,0.4); color: #fff; }
        .table th { font-size: 12px; text-transform: uppercase; color: #64748B; border-bottom: 1px solid #E2E8F0; padding: 15px; }
        .table td { vertical-align: middle; padding: 15px; border-bottom: 1px solid #F1F5F9; }
        .badge-pending { background: #FEF3C7; color: #92400E; }
        .badge-approved { background: #D1FAE5; color: #065F46; }
        .badge-rejected { background: #FEE2E2; color: #991B1B; }
        @media(max-width: 992px) { .main-wrapper { margin-left: 0; padding: 20px; } .mobile-toggle { display: block; } }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-wrapper">
    <div class="d-flex align-items-center mb-4">
        <button class="mobile-toggle" id="mobileToggleBtn"><i class="bi bi-list"></i></button>
        <h3 class="fw-bold mb-0">Withdraw Funds</h3>
    </div>
    <?= $msg ?>
    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <div class="card-modern">
                <h5 class="fw-bold mb-3">Request Payout</h5>
                <p class="text-muted small mb-4">Min. withdrawal: $<?= $min_withdraw ?></p>
                <h2 class="mb-4 fw-bold" style="color: #15A393;">$<?= number_format($balance, 4) ?></h2>
                <form method="POST">
                    <input type="number" step="0.01" name="amount" class="form-control mb-3" placeholder="Amount ($)" required>
                    <button class="btn btn-gradient">Request Withdrawal</button>
                </form>
            </div>
        </div>
        <div class="col-12 col-lg-7">
            <div class="card-modern">
                <h5 class="fw-bold mb-4">Withdrawal History</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Date</th><th>Amount</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if(empty($history)): ?><tr><td colspan="3" class="text-center text-muted py-4">No withdrawals yet.</td></tr>
                            <?php else: foreach($history as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                                    <td class="fw-bold">$<?= number_format($row['amount'], 2) ?></td>
                                    <td>
                                        <?php if($row['status'] == 'pending'): ?><span class="badge badge-pending px-3 py-2 rounded-pill">Pending</span>
                                        <?php elseif($row['status'] == 'approved'): ?><span class="badge badge-approved px-3 py-2 rounded-pill">Approved</span>
                                        <?php else: ?><span class="badge badge-rejected px-3 py-2 rounded-pill">Rejected</span><?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>