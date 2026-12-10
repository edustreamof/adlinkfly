<?php
require_once 'config.php';
require_once 'api_helper.php';
if (!isset($_SESSION['user_id'])) { header('Location: /login'); exit; }
$user_id = $_SESSION['user_id'];
$current = 'tools';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_key'])) {
    $res = api_request("/api/generate_key", "POST", ['user_id' => $user_id]);
    if (($res['status'] ?? '') === 'success') { header('Location: /tools?gen=1'); exit; } else { $msg = "<div class='alert alert-danger border-0 shadow-sm'>Error generating key.</div>"; }
}
if (isset($_GET['revoke'])) {
    api_request("/api/revoke_key", "POST", ['user_id' => $user_id, 'key_id' => (int)$_GET['revoke']]);
    header('Location: /tools?rev=1'); exit;
}

$keysData = api_request("/api/user_keys?user_id=" . $user_id);
$keys = $keysData['keys'] ?? [];
$firstKey = !empty($keys) ? $keys[0]['api_key'] : 'YOUR_API_KEY';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Developers API - <?= SITE_NAME ?></title>
    <script src="/zoom-lock.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --gradient: linear-gradient(135deg, #467FF8 0%, #2CCFB4 55%, #15A393 100%); --bg: #F8FAFC; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: #1E293B; }
        .main-wrapper { margin-left: 290px; padding: 30px; transition: 0.3s; }
        .mobile-toggle { display: none; background: none; border: none; font-size: 28px; color: #1E293B; cursor: pointer; padding: 0; margin-right: 15px; }
        .card-modern { background: #fff; border-radius: 16px; padding: 24px; border: 1px solid #E2E8F0; box-shadow: 0 4px 20px rgba(0,0,0,0.02); height: 100%; }
        
        .card-header-custom { padding: 15px 20px; border-bottom: 1px solid #E2E8F0; background: #F8FAFC; border-radius: 16px 16px 0 0; font-weight: 800; display: flex; justify-content: space-between; align-items: center; }
        
        /* API Key Item */
        .api-key-item { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; border-bottom: 1px solid #F1F5F9; gap: 10px; flex-wrap: wrap; }
        .api-key-code { font-family: monospace; background: #F8FAFC; padding: 8px 12px; border-radius: 8px; border: 1px solid #E2E8F0; font-size: 14px; letter-spacing: 0.5px; color: #1E293B; word-break: break-all; }
        
        /* Code Blocks */
        .code-block-wrapper { position: relative; margin-bottom: 20px; }
        .code-block { background: #1E293B; color: #E2E8F0; padding: 20px; border-radius: 12px; font-family: 'Courier New', monospace; font-size: 13px; overflow-x: auto; }
        .code-block .highlight { color: #38BDF8; }
        .code-block .string { color: #A7F3D0; }
        .code-block .keyword { color: #F472B6; }
        .copy-btn { position: absolute; top: 12px; right: 12px; background: rgba(255,255,255,0.1); border: none; color: #fff; border-radius: 6px; padding: 6px 10px; font-size: 12px; transition: 0.2s; cursor: pointer; }
        .copy-btn:hover { background: rgba(255,255,255,0.2); }
        
        .btn-gradient { background: var(--gradient); color: #fff; border-radius: 12px; padding: 8px 20px; font-weight: 700; border: none; transition: 0.3s; }
        .btn-gradient:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(44,207,180,0.4); color: #fff; }
        
        @media(max-width: 992px) { .main-wrapper { margin-left: 0; padding: 20px; } .mobile-toggle { display: block; } }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-wrapper">
    <div class="d-flex align-items-center mb-4">
        <button class="mobile-toggle" id="mobileToggleBtn"><i class="bi bi-list"></i></button>
        <h3 class="fw-bold mb-0">Developers API</h3>
    </div>
    
    <?= $msg ?>
    <?php if (isset($_GET['gen'])): ?><div class="alert alert-success border-0 shadow-sm"><i class="bi bi-check-circle-fill me-2"></i>New API key generated successfully.</div><?php endif; ?>
    <?php if (isset($_GET['rev'])): ?><div class="alert alert-info border-0 shadow-sm"><i class="bi bi-info-circle-fill me-2"></i>API key revoked.</div><?php endif; ?>
    
    <div class="row g-4">
        <!-- Left Column: Key Management -->
        <div class="col-lg-5">
            <div class="card-modern p-0">
                <div class="card-header-custom">
                    <span>Your API Keys</span>
                    <form method="POST" class="m-0"><button type="submit" name="generate_key" class="btn btn-gradient btn-sm"><i class="bi bi-plus-lg"></i> New Key</button></form>
                </div>
                <div>
                    <?php if(empty($keys)): ?>
                        <div class="p-5 text-center text-muted">
                            <i class="bi bi-key fs-1 d-block mb-3"></i>
                            No API keys yet.<br>Click "New Key" to create one.
                        </div>
                    <?php else: ?>
                        <?php foreach ($keys as $k): ?>
                            <div class="api-key-item">
                                <div class="w-100 mb-2">
                                    <div class="api-key-code" id="key-<?= $k['id'] ?>"><?= htmlspecialchars($k['api_key']) ?></div>
                                    <small class="text-muted d-block mt-1">Created: <?= date('M d, Y', strtotime($k['created_at'])) ?></small>
                                </div>
                                <div class="d-flex gap-2 w-100 justify-content-end">
                                    <button class="btn btn-sm btn-light text-primary border" onclick="copyToClipboard('key-<?= $k['id'] ?>', this)">
                                        <i class="bi bi-clipboard"></i> Copy
                                    </button>
                                    <a href="?revoke=<?= $k['id'] ?>" class="btn btn-sm btn-light text-danger border" onclick="return confirm('Are you sure you want to revoke this key? Any apps using it will break.')">
                                        <i class="bi bi-trash"></i> Revoke
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column: API Documentation -->
        <div class="col-lg-7">
            <div class="card-modern p-4">
                <h5 class="fw-bold mb-3">API Documentation</h5>
                <p class="text-muted small mb-4">Use our API to shorten links programmatically. We return JSON responses.</p>
                
                <h6 class="fw-bold mb-2">1. Shorten Endpoint</h6>
                <p class="small text-muted mb-2">Send a <code>GET</code> request to this URL:</p>
                <div class="code-block-wrapper">
                    <!-- UPDATED API URL HERE -->
                    <div class="code-block" id="endpoint-url">https://links.edustream.indevs.in/?api=<span class="highlight"><?= $firstKey ?></span>&url=<span class="string">https://example.com</span>&alias=<span class="keyword">optional</span></div>
                    <button class="copy-btn" onclick="copyToClipboard('endpoint-url', this)">Copy</button>
                </div>

                <h6 class="fw-bold mb-2 mt-4">2. JSON Response</h6>
                <div class="code-block-wrapper">
                    <div class="code-block" id="json-response">
{
  <span class="highlight">"status"</span>: <span class="string">"success"</span>,
  <span class="highlight">"message"</span>: <span class="string">""</span>,
  <span class="highlight">"shortenedUrl"</span>: <span class="string">"https://links.edustream.indevs.in/optional"</span>
}
                    </div>
                    <button class="copy-btn" onclick="copyToClipboard('json-response', this)">Copy</button>
                </div>

                <h6 class="fw-bold mb-2 mt-4">3. Usage Example (PHP)</h6>
                <div class="code-block-wrapper">
                    <div class="code-block" id="php-example">
<span class="keyword">$api_key</span> = <span class="string">"<?= $firstKey ?>"</span>;<br>
<span class="keyword">$long_url</span> = urlencode(<span class="string">"https://google.com"</span>);<br>
<span class="keyword">$api_url</span> = <span class="string">"https://links.edustream.indevs.in/?api={$api_key}&url={$long_url}"</span>;<br>
<span class="keyword">$result</span> = @json_decode(file_get_contents(<span class="keyword">$api_url</span>), TRUE);<br>
<span class="keyword">if</span>(<span class="keyword">$result</span>["status"] === <span class="string">'error'</span>) {<br>
&emsp;<span class="keyword">echo</span> <span class="keyword">$result</span>["message"];<br>
} <span class="keyword">else</span> {<br>
&emsp;<span class="keyword">echo</span> <span class="keyword">$result</span>["shortenedUrl"];<br>
}
                    </div>
                    <button class="copy-btn" onclick="copyToClipboard('php-example', this)">Copy</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Copy to Clipboard Function
    function copyToClipboard(elementId, btn) {
        // Get the text, but remove any <br> tags and replace with newlines for proper copying
        let textToCopy = document.getElementById(elementId).innerHTML;
        textToCopy = textToCopy.replace(/<br\s*\/?>/gi, '\n');
        
        // Create a temporary element to strip HTML tags
        const tempDiv = document.createElement("div");
        tempDiv.innerHTML = textToCopy;
        const cleanText = tempDiv.textContent || tempDiv.innerText || "";

        navigator.clipboard.writeText(cleanText).then(() => {
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check2 text-success"></i> Copied!';
            setTimeout(() => { btn.innerHTML = originalText; }, 2000);
        }).catch(err => { 
            console.error('Failed to copy: ', err); 
            alert("Failed to copy to clipboard.");
        });
    }
</script>
</body>
</html>