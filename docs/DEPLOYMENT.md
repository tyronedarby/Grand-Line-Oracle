# Deployment

Use PHP 8.3 or later with the Laravel extensions, Argon2id, Fileinfo and PDO MySQL. Point the web server document root to `public/`. Use a dedicated MySQL database and application account. Supply production configuration through the environment.

```sh
composer install --no-dev --prefer-dist --optimize-autoloader
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Provide a persistent APP_KEY, APP_URL with the canonical HTTPS hostname, APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true, HASH_DRIVER=argon2id, DB_CONNECTION=mysql, database credentials and a configured mail transport. Generate the application key once for a new installation. Preserve it across deployments. Keep database sessions and a shared cache on multi-instance deployments. Grant the web process write access to bootstrap/cache and storage. Keep avatars and the private evidence directory (storage/app/private/evidence) on persistent storage across releases. Include evidence files in backups alongside MySQL. For evidence uploads, configure PHP to accept at least 2 MB per file and 8 MB per request. For object storage, configure the public disk and install the corresponding Flysystem adapter.

Wiki search and new citations use the public MediaWiki API at `https://onepiece.fandom.com/api.php`. Allow outbound HTTPS from the PHP server and configure a trusted CA bundle. No API key is required. Searches are cached for 15 minutes and verified article titles for one hour. Saved citations render from the database.

Set up automated MySQL backups, test restoration and monitor application errors. No background worker is required for this increment. If deploying scheduled jobs later, invoke `php artisan schedule:run` each minute and provision workers for queued jobs.

Register the initial administrator normally, then have a database operator promote that specific account by its unique username key. The /admin screen can publish entries and manage prediction markets. The default seeder is intentionally empty. Keep test databases separate from production.
