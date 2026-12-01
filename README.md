# Bassoon CMS

A WordPress-inspired CMS built on PHP 8.4, MySQL 8.4, and PDO. The PHP admin supports creating, editing, publishing, and unpublishing pages. Published pages are available through a server-rendered theme and a read-only JSON API. The optional React/Vite theme consumes that API and uses Tailwind CSS.

## Run locally with Docker

Install Docker with Compose. From the repository root, copy `.env.example` to `.env` and set `CMS_LOCAL_DB_PASSWORD` to a strong random password. Keep the same password for subsequent starts so it matches the database volume.

```bash
docker compose up --build -d
docker compose ps
```

The database creates its schema on the first start. To create an administrator, replace `admin@example.com` with your email and run:

```bash
docker compose exec -e CMS_ADMIN_EMAIL=admin@example.com cms bash
```

At the container's Bash prompt, enter an administrator password of at least 15 characters when asked:

```bash
read -rsp 'Admin password: ' cms_password
printf '\n'
printf '%s\n' "$cms_password" | php bin/install.php
unset cms_password
exit
```

Open [the admin sign-in](http://localhost:10000/admin/login) and create and publish a page. View it through the [PHP theme](http://localhost:10000/) or the [React theme](http://localhost:5173/). The local React dev server forwards content requests to PHP automatically. Unpublished drafts are visible only in the admin editor.

Run `docker compose down` to stop the stack. MySQL data is retained in the Compose volume.

## Run on Windows without Docker

Install PHP 8.4 and MySQL 8.4, start the MySQL service, and open PowerShell in the repository folder. Confirm PowerShell can find the expected PHP installation:

```powershell
php -v
php --ini
php -m | Select-String 'pdo_mysql|sodium|curl'
php -r 'print_r(password_algos());'
```

Enable missing extensions in the `php.ini` listed by `php --ini`. The CMS needs the `pdo_mysql` driver, and the password algorithm list must include `argon2id`.

Run the following in MySQL Workbench or the MySQL client as an administrator. Replace the placeholder with a new database password.

```sql
CREATE DATABASE bassoon CHARACTER SET utf8mb4;
CREATE USER 'bassoon'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_A_RANDOM_PASSWORD';
GRANT ALL PRIVILEGES ON bassoon.* TO 'bassoon'@'127.0.0.1';
```

In PowerShell, set the database credentials, create the first admin, and start PHP. Replace the example email with the address you want to use. Use the same database password you set in MySQL, and choose a different administrator password of at least 15 characters.

```powershell
$env:DB_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=bassoon;charset=utf8mb4'
$env:DB_USER = 'bassoon'
$env:DB_PASSWORD = [System.Net.NetworkCredential]::new('', (Read-Host 'MySQL password' -AsSecureString)).Password
$env:CMS_ADMIN_EMAIL = 'admin@example.com'
$env:CMS_ENV = 'development'
$OutputEncoding = [System.Text.UTF8Encoding]::new($false)
$adminPassword = [System.Net.NetworkCredential]::new('', (Read-Host 'New CMS admin password' -AsSecureString)).Password
$adminPassword | php bin/install.php
Remove-Variable adminPassword
```

After the installer prints `Schema and admin account created.`, start the server **in the same PowerShell window**:

```powershell
php -S 127.0.0.1:10000 -t public bin/router.php
```

Open [the health check](http://127.0.0.1:10000/healthz), then [sign in](http://127.0.0.1:10000/admin/login). If setup fails, keep the first terminal error. Run `php --ini` and check the MySQL service and port if PHP reports a missing driver or a refused database connection.

The PHP site and admin work with PHP and MySQL alone. To run the optional React theme, install Node 22.12 or later and run `npm ci` followed by `npm run dev` from `frontend` in a second terminal. The dev server proxies content requests to PHP on port 10000.

## Run locally with installed PHP and MySQL

Requirements are PHP 8.4 with PDO MySQL, Sodium, and cURL, plus MySQL 8.4. The Dockerfile bundles the PHP runtime. The optional frontend requires Node 22.12 or newer.

1. Create an empty MySQL database. Export `DB_DSN` (for example, `mysql:host=127.0.0.1;port=3306;dbname=bassoon;charset=utf8mb4`), `DB_USER`, and `DB_PASSWORD`. Export `CMS_ADMIN_EMAIL`.
2. Run the installer with a password from a secure terminal prompt. The installation account needs permission to create tables in the database. Run this command once per administrator you intend to create.

   ```bash
   read -rsp 'Admin password: ' cms_password && printf '\n'
   printf '%s\n' "$cms_password" | php bin/install.php
   unset cms_password
   ```

3. Run the development server from the repository root. The development environment is for loopback HTTP.

   ```bash
   CMS_ENV=development php -S 127.0.0.1:10000 -t public bin/router.php
   ```

4. Sign in at `/admin/login`. Visit `/healthz` to check connectivity and schema availability.

To run the React theme locally:

```bash
cd frontend
npm ci
npm run dev
```

## Plugins and templates

Set `CMS_THEME=classic` for the HTML/CSS theme or `CMS_THEME=bootstrap` for the locally served Bootstrap theme. New PHP themes live in `themes/<name>/` and provide `index.php` and `page.php`. Use the supplied `$data` and escape content with `Cms\Http::escape()`. Serve theme assets locally under `public/` and add their paths to the development router when required.

PHP plugins live in `plugins/` and return a registration callable that receives `Cms\Extensions`. Enable approved plugins by basename using `CMS_PLUGINS=site-title`. The sample plugin registers a `site.title` filter. Plugins and PHP templates execute with the application process's privileges, so review their code before enabling them.

JavaScript themes can use `GET /api/pages` and `GET /api/pages/<slug>`. The public API returns published content only. Draft editing and admin sessions stay on the backend.

## Integrity and AI drafting

The release manifest records SHA-256 digests for application core, routing, SQL, themes, plugins, and web configuration. An Ed25519 signature authenticates the manifest against the public key supplied through the deployment settings. Docker startup verifies the manifest, and production requests check it again. Run the service from an immutable image and restrict deployment access so the verifier and its trust key stay protected.

This release includes signed files in `release/`. Set `CMS_INTEGRITY_PUBLIC_KEY` to the value in `release/public-key.txt` for this release. The initial signing key was generated for this release only. For subsequent releases, use a key you control and store the private key outside the checkout and hosting runtime. Re-sign after changing any manifest-covered file.

1. Run `php bin/integrity.php keygen` in a private terminal during initial key setup. Store the private key in a secret manager.
2. In a trusted release environment with both keys provided through environment variables, run `php bin/integrity.php sign` followed by `php bin/integrity.php verify`.
3. Copy `var/core.json` and `var/core.sig` into `release/`, and update `release/public-key.txt` if the key changed. Update the deployment trust key through Render settings when rotating keys.

The editor shows an AI drafting tool when `OPENAI_API_KEY` is set on the backend. It sends the editor's brief to OpenAI and puts the result in the edit form for review. Set `OPENAI_MODEL` to override the default model. Keep the API key on the backend.

## Deploy on Render and Vercel

1. Provision a MySQL instance accessible to Render, with TLS and a trusted server CA. Run the installer with a schema migration account against that instance. For the web process, give a dedicated account only the required grants. It needs `SELECT, UPDATE` on `users`, `SELECT, INSERT, UPDATE` on `pages` and `login_limits`, and `SELECT, INSERT` on `audit_log`.
2. Create a Render Blueprint from the GitHub repository and `render.yaml`. Set `DB_DSN`, `DB_USER`, `DB_PASSWORD`, and `CMS_INTEGRITY_PUBLIC_KEY`. Add the MySQL CA as a Render secret file (for example, `mysql-ca.pem`) and set `DB_SSL_CA=/etc/secrets/mysql-ca.pem`. Set optional backend AI settings in Render. The container listens on port 10000 and uses `/healthz` as its readiness path. Use one backend instance while sessions are stored on local disk.
3. Import the same GitHub repository into Vercel with `frontend` as its Root Directory. Set `VITE_CMS_URL` to the HTTPS Render service origin and deploy. Set the variable for each Vercel environment you intend to use.
4. Verify Render's `/healthz`, open `/admin/login`, publish a sample page, and confirm it shows on Vercel.

This release uses a single administrator permission level, application login throttling, session expiry and rotation, CSRF protection, native PDO prepared statements, Argon2id password hashes, escaped output, and a publish audit log. Production operations still need database backups, credential rotation, and monitoring.
