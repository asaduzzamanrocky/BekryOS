# BakeryOS deployment

Use the quick tunnel only for a temporary demonstration. Use the cPanel or Ubuntu
instructions for a persistent deployment. Never commit a populated `.env` file.
Copy [.env.production.example](./.env.production.example) to `.env` and replace
the placeholders on the server.

## 1. Temporary Cloudflare quick tunnel from this PC

This exposes the local app publicly for a short demo; it is not a production
hosting setup. Use synthetic demo data only.

1. From the repository root in PowerShell, build production assets and remove
   the Vite development-server marker:

    ```powershell
    npm run build
    if (Test-Path .\public\hot) { Remove-Item .\public\hot }
    ```

2. In terminal 1, start Laravel:

    ```powershell
    php artisan serve --host 127.0.0.1 --port 8000
    ```

3. In terminal 2, start the Cloudflare quick tunnel:

    ```powershell
    cloudflared tunnel --url http://127.0.0.1:8000
    ```

    Copy the generated `https://....trycloudflare.com` address. In the local
    `.env` (not `.env.production.example`), set:

    ```dotenv
    APP_ENV=production
    APP_DEBUG=false
    APP_URL=https://YOUR-QUICK-TUNNEL-URL
    SESSION_SECURE_COOKIE=true
    ```

    Restart `php artisan serve` after changing the environment. If the app has a
    cached config, run `php artisan config:clear` before restarting it. Keep the
    tunnel terminal open while the demo is available. Quick tunnel URLs may
    change and the PC must remain online.

## 2. cPanel with PHP 8.4+

1. Create a MySQL database and user in cPanel and grant the user access.
2. Upload the repository outside `public_html` where possible. Set the domain's
   document root to the repository's `public` directory; do not expose the
   project root or `.env`.
3. Copy `.env.production.example` to `.env`; fill in the production URL,
   database, mail, and storage settings. Set `APP_ENV=production` and
   `APP_DEBUG=false`.
4. Select PHP 8.4+ and enable the required PHP extensions for Laravel, PDO
   MySQL, file uploads, and image handling. Install Composer dependencies and
   Node build dependencies in the project root, then run:

    ```sh
    composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
    npm ci
    npm run build
    php artisan key:generate
    php artisan migrate --force
    php artisan storage:link
    php artisan bakeryos:demo-seed
    php artisan optimize
    ```

    Run `bakeryos:demo-seed` only on a fresh database. Its temporary passwords
    are printed to the command output once; capture them securely.

5. Ensure `storage` and `bootstrap/cache` are writable by the PHP-FPM user.
   Do not make the entire project world-writable.
6. Add this cPanel cron job (replace the path and PHP binary if needed):

    ```cron
    * * * * * cd /home/CPANEL_USER/bakeryos && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
    ```

7. Enable AutoSSL for the domain and verify HTTPS, session cookies, queue
   processing, mail delivery, and uploads.

## 3. Ubuntu 24.04 VPS, Nginx, PHP 8.4-FPM, and MySQL 8

Install Nginx, PHP 8.4-FPM with Laravel's required extensions, MySQL 8,
Composer, Node.js/npm, Supervisor, Git, and Certbot. Create a non-root deploy
user and a MySQL database/user with a strong password. Deploy the repository to
`/var/www/bakeryos/current` (or change the paths in `deploy/`).

1. Copy `.env.production.example` to `.env` and configure the domain, MySQL,
   mail, and public filesystem. Keep `APP_DEBUG=false`.
2. Install the Nginx site:

    ```sh
    sudo cp deploy/nginx.conf /etc/nginx/sites-available/bakeryos
    sudo ln -s /etc/nginx/sites-available/bakeryos /etc/nginx/sites-enabled/bakeryos
    sudo nginx -t
    sudo systemctl reload nginx
    ```

    Edit the `server_name` and root in the installed site for your domain and
    release path.

3. Run the initial setup as the deploy user:

    ```sh
    cd /var/www/bakeryos/current
    composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
    npm ci
    npm run build
    php artisan key:generate
    php artisan migrate --force
    php artisan storage:link
    php artisan bakeryos:demo-seed
    php artisan optimize
    ```

    Capture demo passwords securely from the command output. Do not paste them
    into tickets or commit them.

4. Install the queue worker:

    ```sh
    sudo cp deploy/supervisor.conf /etc/supervisor/conf.d/bakeryos-worker.conf
    sudo supervisorctl reread
    sudo supervisorctl update
    sudo supervisorctl status bakeryos-worker:*
    ```

5. Add the Laravel scheduler cron entry for the deploy user:

    ```cron
    * * * * * cd /var/www/bakeryos/current && php artisan schedule:run >> /dev/null 2>&1
    ```

6. Issue and renew TLS with Certbot:

    ```sh
    sudo apt install certbot python3-certbot-nginx
    sudo certbot --nginx -d example.com -d www.example.com
    sudo certbot renew --dry-run
    ```

7. Make `storage` and `bootstrap/cache` writable by the PHP-FPM user, test
   `/up`, login, queue jobs, scheduled jobs, uploads, backups, and restore
   procedures.

For subsequent releases, review and run `deploy/deploy.sh`. It uses
`APP_DIR` when provided and otherwise defaults to `/var/www/bakeryos/current`.
