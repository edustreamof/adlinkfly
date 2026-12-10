<?php
require_once 'config.php';
require_once 'api_helper.php';
if (!isset($_SESSION['user_id'])) { header('Location: /login'); exit; }
$user_id = $_SESSION['user_id'];
$current = 'manage-links';

$msg = '';
if (isset($_GET['delete'])) {
    api_request("/api/delete_link", "POST", ['user_id' => $user_id, 'link_id' => (int)$_GET['delete']]);
    header('Location: /manage-links?deleted=1'); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_link'])) {
    $dest = trim($_POST['destination'] ?? '');
    if (filter_var($dest, FILTER_VALIDATE_URL)) {
        $res = api_request("/api/update_link", "POST", ['user_id' => $user_id, 'link_id' => (int)$_POST['link_id'], 'destination' => $dest]);
        if (($res['status'] ?? '') === 'success') { header('Location: /manage-links?updated=1'); exit; } else { $msg = "<div class='alert alert-danger border-0 shadow-sm'>Error updating link.</div>"; }
    }
}

$linksData = api_request("/api/user_links?user_id=" . $user_id);
$links = $linksData['links'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Links - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%); --bg: #F8FAFC; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: #1E293B; }
        .main-wrapper { margin-left: 290px; padding: 30px; transition: 0.3s; }
        .mobile-toggle { display: none; background: none; border: none; font-size: 28px; color: #1E293B; cursor: pointer; padding: 0; margin-right: 15px; }
        .card-modern { background: #fff; border-radius: 16px; padding: 24px; border: 1px solid #E2E8F0; box-shadow: 0 4px 20px rgba(0,0,0,0.02); }
        .table th { font-size: 12px; text-transform: uppercase; color: #64748B; border-bottom: 1px solid #E2E8F0; padding: 15px; }
        .table td { vertical-align: middle; padding: 15px; border-bottom: 1px solid #F1F5F9; }
        .badge-src { padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 700; }
        .badge-src.manual { background: #E2E8F0; color: #475569; }
        .badge-src.api { background: #DBEAFE; color: #1E40AF; }
        .badge-src.guest { background: #FEF3C7; color: #92400E; }
        .btn-gradient { background: var(--gradient); color: #fff; border-radius: 12px; padding: 10px 20px; font-weight: 700; border: none; transition: 0.3s; }
        .btn-gradient:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(44,207,180,0.4); color: #fff; }
        @media(max-width: 992px) { .main-wrapper { margin-left: 0; padding: 20px; } .mobile-toggle { display: block; } }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-wrapper">
    <div class="d-flex align-items-center mb-4">
        <button class="mobile-toggle" id="mobileToggleBtn"><i class="bi bi-list"></i></button>
        <h3 class="fw-bold mb-0">Manage Links</h3>
    </div>
    <?= $msg ?>
    <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success border-0 shadow-sm">Link deleted successfully.</div><?php endif; ?>
    <?php if (isset($_GET['updated'])): ?><div class="alert alert-success border-0 shadow-sm">Link updated successfully.</div><?php endif; ?>
    
    <div class="card-modern">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Short URL</th><th>Destination</th><th>Source</th><th>Clicks</th><th>Created</th><th>Action</th></tr></thead>
                <tbody>
                <?php if(empty($links)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No links yet. Create some from the Dashboard!</td></tr>
                <?php else: ?>
                    <?php foreach ($links as $l): ?>
                        <tr>
                            <td><a href="<?= SITE_URL . htmlspecialchars($l['alias'] ?? '') ?>" target="_blank" class="text-decoration-none fw-bold" style="color: #467FF8;"><?= htmlspecialchars($l['alias'] ?? '') ?></a></td>
                            <td class="text-muted text-truncate" style="max-width: 200px;"><?= htmlspecialchars($l['destination'] ?? '') ?></td>
                            <td><span class="badge-src <?= htmlspecialchars($l['source'] ?? '') ?>"><?= strtoupper(htmlspecialchars($l['source'] ?? '')) ?></span></td>
                            <td class="fw-bold"><?= (int)($l['clicks'] ?? 0) ?></td>
                            <td class="text-muted small"><?= isset($l['created_at']) ? date('M d, Y', strtotime($l['created_at'])) : '—' ?></td>
                            <td>
                                <button class="btn btn-sm btn-light text-primary edit-btn" data-id="<?= $l['id'] ?? 0 ?>" data-dest="<?= htmlspecialchars($l['destination'] ?? '') ?>" data-bs-toggle="modal" data-bs-target="#editModal"><i class="bi bi-pencil"></i></button>
                                <a href="?delete=<?= $l['id'] ?? 0 ?>" class="btn btn-sm btn-light text-danger" onclick="return confirm('Delete this link?')"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;border:none">
            <div class="modal-header border-0 pb-0"><h5 class="fw-bold">Edit Link</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="link_id" id="editLinkId">
                    <div class="mb-3"><label class="form-label fw-bold small">Destination URL</label><input type="url" name="destination" id="editDestination" class="form-control" style="border-radius:12px;" required></div>
                    <button type="submit" name="edit_link" class="btn btn-gradient w-100">Update Link</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.edit-btn').forEach(b => b.addEventListener('click', function(){
    document.getElementById('editLinkId').value = this.dataset.id;
    document.getElementById('editDestination').value = this.dataset.dest;
}));
</script>
</body>
</html>