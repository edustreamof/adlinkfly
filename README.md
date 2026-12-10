# Linkly – Free Monetised URL Shortener

A self-hosted, monetised URL shortener that you can deploy using free hosting services. Linkly combines PHP hosting, a Node.js backend, MySQL-compatible database, WordPress integration and Cloudflare Workers to provide a complete URL-shortening platform.

## 📸 Website Preview

<!-- Add your Linkly website screenshot URL below -->

![Linkly Website Preview](YOUR_WEBSITE_SCREENSHOT_URL)

---

## ✨ Features

- Self-hosted URL-shortening platform.
- Monetised links and advertising integration.
- PHP-based frontend.
- Node.js API backend.
- TiDB and other MySQL-compatible database support.
- WordPress integration using LinkGuard Safelink.
- Cloudflare Worker integration.
- Cloudflare Turnstile support.
- Separate frontend and backend hosting.
- Custom domain support.
- Free hosting options available.

## 🏗️ Project Structure

The repository contains the following files and folders:

```text
Linkly/
│
├── adlinkfly/
│   └── Frontend PHP application
│
├── api/
│   └── Node.js backend API
│
├── linkguard-safelink/
│   └── WordPress Safelink plugin
│
├── LICENSE
├── README.md
└── adlinkfly.zip
```

## 📋 Requirements

Before starting, arrange the following:

| Requirement | Suggested provider |
|---|---|
| PHP hosting | InfinityFree or any PHP hosting |
| Database | TiDB Cloud or MySQL hosting |
| Node.js hosting | Render or another Node.js provider |
| WordPress hosting | Any WordPress-compatible hosting |
| CDN / Worker | Cloudflare |
| Domain | Any custom domain (optional) |

You can use other providers as long as they support the required technologies and external database connections.

---

# 🚀 Installation Guide

Follow the steps in the given order to set up your own Linkly instance.

## Step 1 – Download and Upload the Frontend

1. Open this GitHub repository.
2. Download the `adlinkfly.zip` file.
3. Open your PHP hosting control panel.
4. Navigate to the website's root directory (usually `htdocs`, `public_html` or `www`).
5. Upload `adlinkfly.zip`.
6. Extract the ZIP file.
7. Make sure the PHP application's files are placed in the correct website root directory.

You can use InfinityFree or any other PHP hosting provider that supports your application requirements.

**Important:** Make sure the website's main `index.php` file is accessible from your domain.

## Step 2 – Create a MySQL Database

Linkly requires a MySQL-compatible database for its backend.

You can use [TiDB Cloud](https://tidbcloud.com/) or any other MySQL-compatible database provider.

### Using TiDB Cloud

1. Visit https://tidbcloud.com/.
2. Create an account or log in.
3. Create a new TiDB cluster.
4. Open the cluster connection details.
5. Create a database named:

```sql
CREATE DATABASE linkly_db;
```

6. Note down the following connection details:

- Database host
- Database port
- Database username
- Database password
- Database name

**Important:** Your database provider must support external connections so that your Node.js backend hosted on Render can communicate with it.

Keep your database credentials private.

## Step 3 – Deploy the Node.js API

The `api` directory contains the Node.js backend.

You need to deploy this directory separately from the PHP frontend.

### Using Render

1. Visit https://render.com/.
2. Sign in using your GitHub account.
3. Click **New → Web Service**.
4. Connect your Linkly GitHub repository.
5. Select the repository.
6. Configure the service:

| Setting | Value |
|---|---|
| Root Directory | `api` |
| Runtime | Node |
| Build Command | `npm install` |
| Start Command | Follow the API package configuration |
| Instance Type | Free or another available plan |

7. Click **Deploy Web Service**.

Wait until the deployment completes successfully.

Your API will receive a public URL similar to:

```text
https://your-linkly-api.onrender.com
```

Save this URL. You will need it in the next step.

### Configure Environment Variables

Open your Render service:

**Dashboard → Your Service → Environment → Add Environment Variable**

Add the following variables:

| Variable | Example / Value |
|---|---|
| `PORT` | `3000` |
| `TIDB_DATABASE` | `linkly_db` |
| `TIDB_HOST` | Your TiDB host |
| `TIDB_PASSWORD` | Your database password |
| `TIDB_PORT` | Your database port |
| `TIDB_USER` | Your database username |

Example configuration (use your own credentials):

```env
PORT=3000
TIDB_DATABASE=linkly_db
TIDB_HOST=your-database-host
TIDB_PASSWORD=your-database-password
TIDB_PORT=4000
TIDB_USER=your-database-username
```

Save the environment variables and redeploy if necessary.

**Note:** The values above are examples. Use the actual connection details provided by your database provider. Follow its TLS/SSL connection requirements if applicable.

## Step 4 – Connect the API to the PHP Website

After successfully deploying the API, open your PHP website's `config.php` file.

Locate the backend API configuration section.

Update the API URL with your deployed Render URL.

Example:

```php
<?php
session_start();

// --- BACKEND API CONFIGURATION ---
define('API_BASE_URL', 'https://your-linkly-api.onrender.com');

// --- SITE CONFIGURATION ---
define('SITE_URL', 'https://your-domain.com/');
define('SITE_NAME', 'Linkly');

// --- WORDPRESS INTEGRATION ---
define('WP_URL', 'https://your-wordpress-domain.com/');
define('WP_INTAKE_SECRET', 'YOUR_PRIVATE_INTEGRATION_SECRET');

// --- CLOUDFLARE TURNSTILE ---
define('TURNSTILE_SITE_KEY', 'YOUR_PUBLIC_SITE_KEY');
define('TURNSTILE_SECRET_KEY', 'YOUR_PRIVATE_SECRET_KEY');

// --- ADMIN CREDENTIALS ---
define('ADMIN_USERNAME', 'your-admin-username');
define('ADMIN_PASSWORD', 'YOUR_STRONG_ADMIN_PASSWORD');

?>
```

### Configuration Details

| Constant | Description |
|---|---|
| `API_BASE_URL` | Your deployed Node.js API URL |
| `SITE_URL` | Your Linkly website URL |
| `SITE_NAME` | Your website name |
| `WP_URL` | Your WordPress website URL |
| `WP_INTAKE_SECRET` | Private integration secret |
| `TURNSTILE_SITE_KEY` | Cloudflare public site key |
| `TURNSTILE_SECRET_KEY` | Cloudflare private secret key |
| `ADMIN_USERNAME` | Your admin username |
| `ADMIN_PASSWORD` | Your admin password |

Save the file after updating the configuration.

**Security:** Never commit a production `config.php` containing real credentials to a public repository. Keep private secrets outside publicly accessible files wherever possible.

## Step 5 – Deploy WordPress

Now you need a separate WordPress website for the Safelink integration.

You can use any hosting provider that supports WordPress.

1. Create a new WordPress website.
2. Connect your domain or subdomain.
3. Complete the WordPress installation.
4. Log in to the WordPress administration dashboard.

Example:

```text
https://your-wordpress-domain.com/wp-admin/
```

## Step 6 – Install LinkGuard Safelink Plugin

The repository contains the `linkguard-safelink` plugin.

### Installation

1. Open your WordPress dashboard.
2. Navigate to **Plugins → Add New Plugin**.
3. Click **Upload Plugin**.
4. Select the LinkGuard Safelink ZIP file.
5. Click **Install Now**.
6. Activate the plugin.

### Configure the Plugin

Open the LinkGuard Safelink plugin settings.

Configure the following:

- **Secret Code:** Set your private integration secret.
- **Final Page URL:** Enter the final destination page URL where visitors should be redirected after completing the Safelink process.

Make sure the secret code matches the corresponding integration configuration in Linkly.

Save your settings.

## Step 7 – Deploy the Cloudflare Worker

Linkly also uses a Cloudflare Worker for external API integration.

### Deployment

1. Visit https://dash.cloudflare.com/.
2. Open **Workers & Pages**.
3. Create a new Worker.
4. Upload or deploy the Worker source code provided for this project.
5. Deploy the Worker.
6. Copy the deployed Worker URL.

Example:

```text
https://your-worker.your-subdomain.workers.dev
```

### Configure Environment Variables

Open your Worker settings:

**Worker → Settings → Variables and Secrets**

Add the environment variables required by the Worker source code.

Use the exact variable names expected by the Worker implementation.

Add the corresponding API endpoint, integration secret and other required configuration values.

Store private credentials as encrypted secrets wherever possible.

Save the settings and redeploy the Worker if required.

Finally, configure the Worker URL in the relevant API integration settings.

---

# ✅ Step 8 – Final Testing

Your Linkly installation should now be ready for testing.

Go through the following checklist:

- [ ] PHP frontend opens successfully.
- [ ] Node.js API is deployed and running.
- [ ] Database connection is working.
- [ ] Frontend is connected to the API.
- [ ] Admin dashboard is accessible.
- [ ] WordPress website is working.
- [ ] LinkGuard Safelink plugin is activated.
- [ ] Secret code is configured correctly.
- [ ] Final destination page is configured.
- [ ] Cloudflare Worker is deployed.
- [ ] Worker integration is working.
- [ ] URL shortening works.
- [ ] Monetisation and redirection flow works.

If all the checks are successful, your self-hosted Linkly installation is ready!

---

## 🛠️ Troubleshooting

### API is not responding

- Check whether your Render service is running.
- Verify your `API_BASE_URL`.
- Check the Render deployment logs.
- Make sure the required environment variables are configured.

### Database connection failed

- Verify the database hostname and port.
- Check your username and password.
- Ensure external connections are allowed.
- Check the database provider's SSL/TLS requirements.

### WordPress Safelink is not working

- Verify that the plugin is activated.
- Check the configured secret code.
- Verify the final destination page URL.
- Ensure the WordPress website is accessible.

### Cloudflare Worker is not working

- Check the Worker deployment status.
- Verify the configured environment variables.
- Check the Worker logs.
- Verify the API integration URL and secret.

---

## 🔐 Security Recommendations

- Never share your database password.
- Never publish your private API keys.
- Never expose your Turnstile secret key.
- Use strong administrator credentials.
- Use HTTPS on all websites.
- Keep your PHP, Node.js and WordPress installations updated.
- Never commit production secrets to GitHub.
- Restrict access to administrative endpoints.

---

## 📜 Licence

This project is distributed under the licence specified in the repository's `LICENSE` file.

Please read the licence before using, modifying or redistributing the project.

---

## ❤️ Credits

Developed with the aim of making monetised URL-shortening technology accessible to everyone.

If you find this project useful, consider giving the repository a ⭐ on GitHub.

**Happy Hosting! 🚀**
