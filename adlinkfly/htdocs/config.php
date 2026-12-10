<?php
session_start();

// --- HIDDEN BACKEND API (Render) ---
// The browser will NEVER see this URL. All calls go through our PHP proxy.
define('API_BASE_URL', 'https://linkly-k.onrender.com'); 

// --- Site Configuration ---
define('SITE_URL', 'https://linkly.site.je/');
define('SITE_NAME', 'Linkly');

// --- WordPress Integration ---
define('WP_URL', 'https://edbyte.fun/');
define('WP_INTAKE_SECRET', 'nZBvVky4TxsZkHzPaAjVK9eEER0CfIqmgfE3yoJi'); 

// --- Turnstile (Optional, handled on backend now) ---
// define('TURNSTILE_SITE_KEY', '...'); 
define('TURNSTILE_SITE_KEY', '0x4AAAAAAEIb9JBRy0kbIQC_');   // Your Public Site Key
define('TURNSTILE_SECRET_KEY', '0x4AAAAAAEIb9DPNdYEsQK37Q7LOWPMDUb4');
// --- Admin Credentials ---
define('ADMIN_USERNAME', 'edustream.fun@gmail.com');
define('ADMIN_PASSWORD', 'vinit=');
?>