# Grand Line Oracle

Predict. Theorize. Become a Legend.

Grand Line Oracle is a public-first One Piece fan community. The supplied preview now runs as a single Laravel application. Its original stylesheet, compass branding, responsive navigation, navy and parchment themes and account dialogs are shared across the Blade views.

## Run locally

Use PHP 8.3–8.5 with PDO MySQL, Mbstring, OpenSSL, Fileinfo, DOM, XML, Ctype, Tokenizer and Argon2id, Composer 2 and MySQL 8.0 or newer. Enable PDO SQLite to run the default in-memory tests. The web app serves its own JavaScript, CSS and Chart.js bundle. Cinzel and Inter use the preview's Google Fonts import and fall back to local fonts.

```sh
composer install
cp .env.example .env
php artisan key:generate
```

On PowerShell use `Copy-Item .env.example .env` for the copy step. Create an empty MySQL database and an application user with access to it. Set DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env, then run:

```sh
php artisan migrate
php artisan storage:link
php artisan serve
```

Open http://localhost:8000. For email recovery, configure a mail transport. The default local mailer writes messages to storage/logs. Set APP_URL to the address used by visitors.

## One Piece Wiki

Open **One Piece Wiki** in the Discover menu to search article titles without an account. When publishing an entry, expand **Cite the One Piece Wiki**, enter a title, and use **Find article** to choose a match. Laravel verifies the title and stores the canonical page ID and title alongside the entry. Readers with spoiler warnings enabled see a neutral link to the source.

## Using the foundation

Guests can browse, search and filter the public catalog, view discussions, charts, crews, profiles and the bounty leaderboard, and save spoiler preferences. Published records appear immediately. Counts, category filters, sentiment, history and rankings come from database queries. An empty installation shows zero totals and empty states.

Registration takes a username, email and password. New members immediately receive an account, private wallet and one 10,000-berry ledger credit. Members can publish theories, open Yes/No or multiple-choice prediction markets, post mysteries and start chapter discussions from the corresponding public section. Authors can attach up to three JPEG, PNG or WebP evidence images (2 MB each) when publishing a theory, mystery or chapter discussion, or choose **Add evidence** on their existing post. Readers can open an image at full size. Members can also upvote, bookmark, comment, join public crews, suggest predictions, commit virtual berries and customize their profiles. The full-page login and registration forms also work without JavaScript.

Administrators use /admin to confirm member theories in **Theory review**, publish catalog records, lock markets and record results or refunds. In **Manage accounts**, search for a username and choose **Freeze account** or **Unfreeze account**. Freezing signs the user out and blocks login. Unfreezing allows them to sign in again. A database operator can assign the initial administrator role to an existing account:

```sql
UPDATE users SET role = 'administrator' WHERE username_key = 'your_registered_username';
```

Public indexing honors publication time, visibility, market state and spoiler preferences. Personal wallet data stays on authenticated pages. Rankings sort by bounty descending, then by account ID ascending. Bounty starts at zero. A new theory thumbs-up awards its author 10,000 bounty and 1,000 berries once per voter per theory. Changing or removing a vote leaves earned rewards in place. The minimum bounty for each rank is 0 for Rookie, 50,000 for Pirate, 100,000 for Captain, 500,000 for Supernova, 1,000,000 for Yonko Commander, 3,000,000 for Yonko and 5,000,000 for Pirate King. Confirming a theory awards its author 100,000 bounty by default and sends an in-app notification. Set `CONFIRMED_THEORY_BOUNTY` to adjust future awards. Each theory earns the award once. Other bounty awards, advanced moderation, theory revisions, richer crew roles and curated lore relationships are scheduled in subsequent increments.

## Data and tests

The normal seeder leaves the catalog empty. To load labeled fictional fixtures into a local development database, explicitly run:

```sh
php artisan db:seed --class=DevelopmentSeeder
```

Run the feature suite and code style checks:

```sh
composer test
php vendor/bin/pint --test app bootstrap/app.php database routes tests
```

PHPUnit defaults to SQLite in memory. To test MySQL, set DB_CONNECTION=mysql and DB_DATABASE to a **dedicated disposable test database** in the shell before running Composer tests. RefreshDatabase recreates the test schema. Never point it at a database with content you want to keep.

## Project guide

| Location | Contents |
| --- | --- |
| app/Http | Browsing, participation, authentication, account and admin endpoints |
| app/Models and app/Services | Eloquent relations, public visibility, registration and settlement |
| database | Migrations, user factory and optional development fixtures |
| resources/views | Shared Blade shell, components, auth fallbacks and pages |
| public/css and public/js | Supplied preview styling and progressive browser enhancements |
| tests/Feature | Public access, private actions, authentication, recovery and wallet checks |

See the [requirements](docs/REQUIREMENTS.md), [architecture](docs/ARCHITECTURE.md), [schema](docs/DATABASE.md), [prediction rules](docs/PREDICTION_ENGINE.md), [security notes](docs/SECURITY.md), [deployment guide](docs/DEPLOYMENT.md) and [incremental roadmap](docs/ROADMAP.md).
