require('dotenv').config();
const express = require('express');
const mysql = require('mysql2/promise');
const cors = require('cors');
const bcrypt = require('bcryptjs');
const crypto = require('crypto');

const app = express();
app.use(cors());
app.use(express.json());
app.use(express.urlencoded({ extended: true }));

// --- Database Connection Pool (TiDB) ---
const pool = mysql.createPool({
    host: process.env.TIDB_HOST,
    port: process.env.TIDB_PORT || 4000,
    user: process.env.TIDB_USER,
    password: process.env.TIDB_PASSWORD,
    database: process.env.TIDB_DATABASE || 'linkly_db',
    ssl: {
        rejectUnauthorized: true // Required for TiDB Cloud
    },
    waitForConnections: true,
    connectionLimit: 10,
    queueLimit: 0
});

// --- Helper Functions ---
const generateAlias = async (length = 6) => {
    const chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    let isUnique = false;
    let alias = '';
    while (!isUnique) {
        alias = Array.from({ length }, () => chars[Math.floor(Math.random() * chars.length)]).join('');
        const [rows] = await pool.query('SELECT id FROM short_links WHERE alias = ?', [alias]);
        if (rows.length === 0) isUnique = true;
    }
    return alias;
};

const getSetting = async (key, fallback) => {
    const [rows] = await pool.query('SELECT setting_value FROM settings WHERE setting_key = ?', [key]);
    return rows.length > 0 ? rows[0].setting_value : fallback;
};

// ==========================================
// 1. PUBLIC & GUEST ENDPOINTS
// ==========================================

// Public API (Called via PHP Proxy)
app.get('/api', async (req, res) => {
    const { api: apiKey, url, alias } = req.query;
    
    if (!apiKey) return res.status(400).json({ status: 'error', message: 'Missing API key', shortenedUrl: null });
    if (!url || !/^https?:\/\/.+/i.test(url)) return res.status(400).json({ status: 'error', message: 'Invalid URL', shortenedUrl: null });

    try {
        const [users] = await pool.query('SELECT user_id FROM api_keys WHERE api_key = ?', [apiKey]);
        if (users.length === 0) return res.status(401).json({ status: 'error', message: 'Invalid API key', shortenedUrl: null });
        
        const userId = users[0].user_id;
        let finalAlias = alias;

        if (finalAlias) {
            if (!/^[a-zA-Z0-9_-]{1,50}$/.test(finalAlias)) return res.status(400).json({ status: 'error', message: 'Invalid alias format', shortenedUrl: null });
            const [existing] = await pool.query('SELECT id FROM short_links WHERE alias = ?', [finalAlias]);
            if (existing.length > 0) return res.status(400).json({ status: 'error', message: 'Alias taken', shortenedUrl: null });
        } else {
            finalAlias = await generateAlias();
        }

        await pool.query('INSERT INTO short_links (user_id, alias, destination, source) VALUES (?, ?, ?, ?)', [userId, finalAlias, url, 'api']);
        await pool.query('UPDATE api_keys SET last_used = NOW() WHERE api_key = ?', [apiKey]);

        const siteUrl = process.env.SITE_URL || 'https://linkly.site.je/';
        res.json({ status: 'success', message: '', shortenedUrl: siteUrl + finalAlias });
    } catch (e) {
        res.status(500).json({ status: 'error', message: 'Database error', shortenedUrl: null });
    }
});

// Guest Shorten (Landing Page)
app.post('/guest-shorten', async (req, res) => {
    const { url } = req.body;
    if (!url || !/^https?:\/\/.+/i.test(url)) return res.status(400).json({ status: 'error', message: 'Invalid URL' });

    try {
        const finalAlias = await generateAlias();
        await pool.query('INSERT INTO short_links (user_id, alias, destination, source) VALUES (NULL, ?, ?, ?)', [finalAlias, url, 'guest']);
        const siteUrl = process.env.SITE_URL || 'https://linkly.site.je/';
        res.json({ status: 'success', shortenedUrl: siteUrl + finalAlias });
    } catch (e) {
        res.status(500).json({ status: 'error', message: 'Database error' });
    }
});

// Get Link (For index.php redirect to WordPress)
app.get('/api/get_link', async (req, res) => {
    const { alias } = req.query;
    try {
        const [rows] = await pool.query('SELECT destination FROM short_links WHERE alias = ?', [alias]);
        if (rows.length > 0) res.json({ destination: rows[0].destination });
        else res.status(404).json({ error: 'Not found' });
    } catch (e) {
        res.status(500).json({ error: 'DB error' });
    }
});

// Global Stats (Landing Page)
app.get('/api/global_stats', async (req, res) => {
    try {
        const [[clicks]] = await pool.query('SELECT SUM(clicks) as c FROM short_links');
        const [[links]] = await pool.query('SELECT COUNT(id) as l FROM short_links');
        const [[users]] = await pool.query('SELECT COUNT(id) as u FROM users');
        
        res.json({
            totalClicks: clicks.c || 0,
            totalLinks: links.l || 0,
            totalUsers: users.u || 0
        });
    } catch (e) {
        res.json({ totalClicks: 0, totalLinks: 0, totalUsers: 0 });
    }
});

// Log Completed Click (Final Page)
app.post('/api/log_completed_click', async (req, res) => {
    const { code, token } = req.body;
    const tokenHash = crypto.createHash('md5').update(token).digest('hex');

    try {
        const [linkRows] = await pool.query('SELECT id, user_id, destination FROM short_links WHERE alias = ?', [code]);
        if (linkRows.length === 0) return res.status(404).json({ error: 'Link not found' });
        
        const link = linkRows[0];

        // Check if token already used
        const [tokenRows] = await pool.query('SELECT id FROM completed_clicks WHERE token_hash = ?', [tokenHash]);
        
        if (tokenRows.length === 0) {
            // Increment clicks and log completed click
            await pool.query('UPDATE short_links SET clicks = clicks + 1 WHERE id = ?', [link.id]);
            await pool.query('INSERT INTO completed_clicks (link_id, user_id, token_hash) VALUES (?, ?, ?)', [link.id, link.user_id, tokenHash]);
        }

        res.json({ destination: link.destination });
    } catch (e) {
        res.status(500).json({ error: 'DB error' });
    }
});

// ==========================================
// 2. AUTHENTICATION ENDPOINTS
// ==========================================

app.post('/api/login', async (req, res) => {
    const { email, password } = req.body;
    try {
        const [rows] = await pool.query('SELECT id, password_hash FROM users WHERE email = ?', [email]);
        if (rows.length === 0) return res.status(401).json({ status: 'error', message: 'Invalid credentials' });
        
        const user = rows[0];
        const isValid = await bcrypt.compare(password, user.password_hash);
        
        if (isValid) res.json({ status: 'success', user_id: user.id });
        else res.status(401).json({ status: 'error', message: 'Invalid credentials' });
    } catch (e) {
        res.status(500).json({ status: 'error', message: 'Server error' });
    }
});

app.post('/api/register', async (req, res) => {
    const { username, email, password } = req.body;
    try {
        const [existing] = await pool.query('SELECT id FROM users WHERE email = ? OR username = ?', [email, username]);
        if (existing.length > 0) return res.status(400).json({ status: 'error', message: 'Email or username already taken' });

        const hash = await bcrypt.hash(password, 10);
        const [result] = await pool.query('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)', [username, email, hash]);
        
        res.json({ status: 'success', user_id: result.insertId });
    } catch (e) {
        res.status(500).json({ status: 'error', message: 'Registration failed' });
    }
});

// ==========================================
// 3. DASHBOARD & STATS ENDPOINTS
// ==========================================

app.get('/api/user_stats', async (req, res) => {
    const userId = req.query.user_id;
    if (!userId) return res.status(400).json({ error: 'Missing user_id' });

    try {
        const cpm = parseFloat(await getSetting('cpm_rate', 10));
        const minWithdraw = parseFloat(await getSetting('min_withdraw', 5));

        // Totals
        const [[viewsRow]] = await pool.query('SELECT COUNT(id) as v FROM completed_clicks WHERE user_id = ?', [userId]);
        const totalViews = viewsRow.v;
        const totalEarnings = (totalViews / 1000) * cpm;

        // Withdrawn
        const [[withdrawnRow]] = await pool.query("SELECT SUM(amount) as w FROM withdrawals WHERE user_id = ? AND status IN ('pending', 'approved')", [userId]);
        const totalWithdrawn = withdrawnRow.w || 0;
        const balance = totalEarnings - totalWithdrawn;

        // Today
        const [[todayRow]] = await pool.query('SELECT COUNT(id) as v FROM completed_clicks WHERE user_id = ? AND DATE(created_at) = CURDATE()', [userId]);
        const todayViews = todayRow.v;
        const todayEarnings = (todayViews / 1000) * cpm;

        // Chart Data (Last 30 Days)
        const [chartData] = await pool.query(`
            SELECT DATE(created_at) as date, COUNT(id) as views 
            FROM completed_clicks 
            WHERE user_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) 
            GROUP BY DATE(created_at) ORDER BY date ASC
        `, [userId]);

        const chartLabels = chartData.map(d => d.date);
        const chartViews = chartData.map(d => d.views);

        // Top Links
        const [topLinks] = await pool.query('SELECT alias, destination, clicks FROM short_links WHERE user_id = ? ORDER BY clicks DESC LIMIT 10', [userId]);

        // API Key
        const [keys] = await pool.query('SELECT api_key FROM api_keys WHERE user_id = ? LIMIT 1', [userId]);
        const apiKey = keys.length > 0 ? keys[0].api_key : '';

        // Profile status
        const [[profileRow]] = await pool.query('SELECT profile_completed FROM users WHERE id = ?', [userId]);

        res.json({
            totalViews, totalEarnings, balance, todayViews, todayEarnings, cpm, min_withdraw: minWithdraw,
            chartLabels, chartViews, topLinks, apiKey, profile_completed: profileRow.profile_completed
        });
    } catch (e) {
        res.status(500).json({ error: 'Server error' });
    }
});

// ==========================================
// 4. PROFILE ENDPOINTS
// ==========================================

app.get('/api/user_profile', async (req, res) => {
    const userId = req.query.user_id;
    try {
        const [rows] = await pool.query('SELECT address, upi_id, traffic_source, profile_completed FROM users WHERE id = ?', [userId]);
        res.json({ user: rows.length > 0 ? rows[0] : {} });
    } catch (e) {
        res.status(500).json({ error: 'Server error' });
    }
});

app.post('/api/update_profile', async (req, res) => {
    const { user_id, upi_id, address, traffic_source } = req.body;
    try {
        await pool.query('UPDATE users SET upi_id = ?, address = ?, traffic_source = ?, profile_completed = 1 WHERE id = ?', [upi_id, address, traffic_source, user_id]);
        res.json({ status: 'success' });
    } catch (e) {
        res.status(500).json({ status: 'error', message: 'DB error' });
    }
});

// ==========================================
// 5. WITHDRAWAL ENDPOINTS
// ==========================================

app.get('/api/withdraw_history', async (req, res) => {
    const userId = req.query.user_id;
    try {
        const [rows] = await pool.query('SELECT amount, status, created_at FROM withdrawals WHERE user_id = ? ORDER BY created_at DESC', [userId]);
        res.json({ history: rows });
    } catch (e) {
        res.status(500).json({ error: 'Server error' });
    }
});

app.post('/api/request_withdrawal', async (req, res) => {
    const { user_id, amount } = req.body;
    try {
        await pool.query('INSERT INTO withdrawals (user_id, amount) VALUES (?, ?)', [user_id, amount]);
        res.json({ status: 'success' });
    } catch (e) {
        res.status(500).json({ status: 'error', message: 'DB error' });
    }
});

// ==========================================
// 6. MANAGE LINKS ENDPOINTS
// ==========================================

app.get('/api/user_links', async (req, res) => {
    const userId = req.query.user_id;
    try {
        const [rows] = await pool.query('SELECT id, alias, destination, source, clicks, created_at FROM short_links WHERE user_id = ? ORDER BY created_at DESC', [userId]);
        res.json({ links: rows });
    } catch (e) {
        res.status(500).json({ error: 'Server error' });
    }
});

app.post('/api/delete_link', async (req, res) => {
    const { user_id, link_id } = req.body;
    try {
        await pool.query('DELETE FROM short_links WHERE id = ? AND user_id = ?', [link_id, user_id]);
        res.json({ status: 'success' });
    } catch (e) {
        res.status(500).json({ status: 'error' });
    }
});

app.post('/api/update_link', async (req, res) => {
    const { user_id, link_id, destination } = req.body;
    try {
        await pool.query('UPDATE short_links SET destination = ? WHERE id = ? AND user_id = ?', [destination, link_id, user_id]);
        res.json({ status: 'success' });
    } catch (e) {
        res.status(500).json({ status: 'error' });
    }
});

// ==========================================
// 7. API KEY MANAGEMENT ENDPOINTS
// ==========================================

app.get('/api/user_keys', async (req, res) => {
    const userId = req.query.user_id;
    try {
        const [rows] = await pool.query('SELECT id, api_key, created_at, last_used FROM api_keys WHERE user_id = ? ORDER BY created_at DESC', [userId]);
        res.json({ keys: rows });
    } catch (e) {
        res.status(500).json({ error: 'Server error' });
    }
});

app.post('/api/generate_key', async (req, res) => {
    const { user_id } = req.body;
    const newKey = crypto.randomBytes(32).toString('hex');
    try {
        await pool.query('INSERT INTO api_keys (user_id, api_key) VALUES (?, ?)', [user_id, newKey]);
        res.json({ status: 'success' });
    } catch (e) {
        res.status(500).json({ status: 'error' });
    }
});

app.post('/api/revoke_key', async (req, res) => {
    const { user_id, key_id } = req.body;
    try {
        await pool.query('DELETE FROM api_keys WHERE id = ? AND user_id = ?', [key_id, user_id]);
        res.json({ status: 'success' });
    } catch (e) {
        res.status(500).json({ status: 'error' });
    }
});
// ==========================================
// 8. ADMIN ENDPOINTS
// ==========================================

// Admin Stats
app.get('/api/admin/stats', async (req, res) => {
    try {
        const [[users]] = await pool.query('SELECT COUNT(id) as total FROM users');
        const [[links]] = await pool.query('SELECT COUNT(id) as total FROM short_links');
        const [[views]] = await pool.query('SELECT SUM(clicks) as total FROM short_links');
        const [[withdrawals]] = await pool.query("SELECT COUNT(id) as total FROM withdrawals WHERE status = 'pending'");
        
        res.json({
            totalUsers: users.total || 0,
            totalLinks: links.total || 0,
            totalViews: views.total || 0,
            pendingWithdrawals: withdrawals.total || 0
        });
    } catch (e) {
        res.status(500).json({ error: 'Server error' });
    }
});

// Admin - Get All Users
app.get('/api/admin/users', async (req, res) => {
    try {
        const [rows] = await pool.query(`
            SELECT u.id, u.username, u.email, u.created_at, u.upi_id, u.profile_completed,
            (SELECT COUNT(id) FROM completed_clicks WHERE user_id = u.id) as total_views 
            FROM users u ORDER BY u.created_at DESC
        `);
        res.json({ users: rows });
    } catch (e) {
        res.status(500).json({ error: 'Server error' });
    }
});

// Admin - Get All Withdrawals
app.get('/api/admin/withdrawals', async (req, res) => {
    try {
        const [rows] = await pool.query(`
            SELECT w.id, w.amount, w.status, w.created_at, u.username, u.email, u.upi_id, u.address 
            FROM withdrawals w JOIN users u ON w.user_id = u.id ORDER BY w.created_at DESC
        `);
        res.json({ withdrawals: rows });
    } catch (e) {
        res.status(500).json({ error: 'Server error' });
    }
});

// Admin - Update Withdrawal Status
app.post('/api/admin/update_withdrawal', async (req, res) => {
    const { id, status } = req.body;
    try {
        await pool.query('UPDATE withdrawals SET status = ? WHERE id = ?', [status, id]);
        res.json({ status: 'success' });
    } catch (e) {
        res.status(500).json({ error: 'Server error' });
    }
});

// Admin - Get Settings
app.get('/api/admin/settings', async (req, res) => {
    try {
        const cpm = await getSetting('cpm_rate', 10);
        const min_withdraw = await getSetting('min_withdraw', 5);
        res.json({ cpm, min_withdraw });
    } catch (e) {
        res.status(500).json({ error: 'Server error' });
    }
});

// Admin - Update Settings
app.post('/api/admin/update_settings', async (req, res) => {
    const { cpm, min_withdraw } = req.body;
    try {
        await pool.query('UPDATE settings SET setting_value = ? WHERE setting_key = ?', [cpm, 'cpm_rate']);
        await pool.query('UPDATE settings SET setting_value = ? WHERE setting_key = ?', [min_withdraw, 'min_withdraw']);
        res.json({ status: 'success' });
    } catch (e) {
        res.status(500).json({ error: 'Server error' });
    }
});
// Admin - Get All Links
app.get('/api/admin/links', async (req, res) => {
    try {
        const [rows] = await pool.query(`
            SELECT s.id, s.alias, s.destination, s.source, s.clicks, s.created_at, u.username 
            FROM short_links s 
            LEFT JOIN users u ON s.user_id = u.id 
            ORDER BY s.created_at DESC
        `);
        res.json({ links: rows });
    } catch (e) {
        res.status(500).json({ error: 'Server error' });
    }
});

// --- Server Start ---
const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
    console.log(`Linkly API running on port ${PORT}`);
});
