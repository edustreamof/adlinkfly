<?php
require_once 'config.php';
require_once 'api_helper.php';
if (!isset($_SESSION['user_id'])) { header('Location: /login'); exit; }
$user_id = $_SESSION['user_id'];
$current = 'profile';

$profileData = api_request("/api/user_profile?user_id=" . $user_id);
$user = $profileData['user'] ?? [];
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = trim($_POST['address'] ?? '');
    $upi = trim($_POST['upi_id'] ?? '');
    $traffic = trim($_POST['traffic_source'] ?? '');
    if ($address && $upi && $traffic) {
        $result = api_request("/api/update_profile", "POST", ['user_id' => $user_id, 'address' => $address, 'upi_id' => $upi, 'traffic_source' => $traffic]);
        if (($result['status'] ?? '') === 'success') {
            $user['address'] = $address; $user['upi_id'] = $upi; $user['traffic_source'] = $traffic; $user['profile_completed'] = 1;
            $success_msg = "<div class='alert alert-success border-0 shadow-sm'>Profile updated successfully!</div>";
        } else {
            $success_msg = "<div class='alert alert-danger border-0 shadow-sm'>" . ($result['message'] ?? 'Error updating profile') . "</div>";
        }
    } else {
        $success_msg = "<div class='alert alert-danger border-0 shadow-sm'>Please fill in all fields.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%); --bg: #F8FAFC; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: #1E293B; }
        .main-wrapper { margin-left: 290px; padding: 30px; transition: 0.3s; }
        .mobile-toggle { display: none; background: none; border: none; font-size: 28px; color: #1E293B; cursor: pointer; padding: 0; margin-right: 15px; }
        .card-modern { background: #fff; border-radius: 16px; padding: 30px; border: 1px solid #E2E8F0; box-shadow: 0 4px 20px rgba(0,0,0,0.02); }
        .form-control { border-radius: 12px; padding: 14px; border: 1px solid #E2E8F0; background: #F8FAFC; font-size: 15px; }
        .form-control:focus { border-color: #15A393; box-shadow: 0 0 0 4px rgba(21,163,147,0.1); background: #fff; }
        .btn-gradient { background: var(--gradient); color: #fff; border-radius: 12px; padding: 14px 30px; font-weight: 700; border: none; transition: 0.3s; }
        .btn-gradient:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(44,207,180,0.4); color: #fff; }
        @media(max-width: 992px) { .main-wrapper { margin-left: 0; padding: 20px; } .mobile-toggle { display: block; } }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-wrapper">
    <div class="d-flex align-items-center mb-4">
        <button class="mobile-toggle" id="mobileToggleBtn"><i class="bi bi-list"></i></button>
        <h3 class="fw-bold mb-0">Profile Settings</h3>
    </div>
    <div class="row">
        <div class="col-12 col-lg-8">
            <?= $success_msg ?>
            <div class="card-modern">
                <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
                    <p class="text-muted small mb-0">Keep your payment details up to date to avoid payout delays.</p>
                    <?php if (!empty($user['profile_completed'])): ?><span class="badge bg-success px-3 py-2 rounded-pill"><i class="bi bi-check-circle me-1"></i> Verified</span>
                    <?php else: ?><span class="badge bg-warning text-dark px-3 py-2 rounded-pill"><i class="bi bi-exclamation-circle me-1"></i> Action Required</span><?php endif; ?>
                </div>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">UPI ID (For Payments)</label>
                        <input type="text" name="upi_id" class="form-control" placeholder="yourname@upi" value="<?= htmlspecialchars($user['upi_id'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Full Address</label>
                        <textarea name="address" class="form-control" rows="3" required><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold small">Traffic Source</label>
                        <textarea name="traffic_source" class="form-control" rows="2" placeholder="e.g., My Telegram channel" required><?= htmlspecialchars($user['traffic_source'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-gradient"><i class="bi bi-save me-2"></i> Save Profile</button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>