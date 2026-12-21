# Deploying to Hostinger

How the website (`apps/web`) and the CMS (`apps/cms`) run on the Hostinger Cloud Startup plan, how a
release reaches them, and how to back up and restore. PRD: *Deployment to Hostinger Cloud Startup*,
NFR-05, NFR-10, NFR-12. Workflows: `.github/workflows/deploy-web.yml`, `deploy-cms.yml`.

hPanel menu names change from time to time; where a step names a menu, look for the closest match.

## 1. What runs where

| | Staging | Production |
|---|---|---|
| Website (Node.js app) | `staging.gigastacktechnology.in` | `gigastacktechnology.in` |
| CMS + API (PHP 8.4 site) | `cms-staging.gigastacktechnology.in` | `cms.gigastacktechnology.in` |
| Database | MariaDB `…_gigastack_staging` | MariaDB `…_gigastack` |
| Deploys from | push to `main` | tag `v*` (e.g. `v1.0.0`) |
| Website branch | `deploy/web-staging` | `deploy/web` |
| CMS branch | `deploy/cms-staging` | `deploy/cms` |

Nothing is built on Hostinger. GitHub Actions builds both apps and pushes the result to the deploy
branches above:

- **Website:** Hostinger's Node.js app auto-deploys its branch and runs `npm start`, which starts the
  prebuilt standalone server (`node apps/web/server.js`).
- **CMS:** the workflow connects over SSH, checks out its branch, migrates, rebuilds the caches and
  restarts the queue.

A push to `main` that touches only the website deploys only the website (path filters); a tag deploys
both. When both deploy from the same commit, the website waits for the CMS, because every page is
prerendered from the CMS during the build.

## 2. One-time setup

Do this once for staging, check it end to end (section 6), then repeat for production.

### 2.1 Database

1. **Databases → Management**: create the database and a user with all privileges on it.
2. In phpMyAdmin run `SELECT VERSION();` and compare with the MariaDB version pinned in CI
   (`.github/workflows/ci.yml`, matrix `mariadb-…`). If it differs, change the CI pin to match before
   launch, so migrations are proven on the exact version (NFR-12).
3. Leave collation to the CMS: it creates every table as `utf8mb4_unicode_ci`.

### 2.2 CMS (PHP site)

1. **Domains → Subdomains**: add `cms-staging` (production: `cms`).
2. **Advanced → PHP Configuration** for that subdomain:
   - PHP version **8.4**
   - extensions: `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `exif`, `fileinfo`, `sockets`
   - `upload_max_filesize` **8M**, `post_max_size` **8M** (the media library takes images up to 5 MB)
   - `memory_limit` **512M**, `max_execution_time` **60**
3. **Advanced → SSH Access**: enable SSH. Note the host, the port (usually `65002`) and the username.
4. Over SSH, give the server read access to the repository:
   ```sh
   ssh-keygen -t ed25519 -f ~/.ssh/github_deploy -N "" -C "hostinger cms"
   cat ~/.ssh/github_deploy.pub
   ```
   Add that key in GitHub → repository **Settings → Deploy keys**, read-only. Then:
   ```sh
   printf 'Host github.com\n  IdentityFile ~/.ssh/github_deploy\n  IdentitiesOnly yes\n' >> ~/.ssh/config
   git clone --branch deploy/cms-staging --depth 1 git@github.com:genesis12tech/gigastack-technology.git ~/cms-staging
   ```
   (Production: `deploy/cms` into `~/cms`.) The first clone works only after the first CMS deploy has
   pushed the branch; for the first deploy, see 2.5.
5. Point the subdomain at the CMS's `public` folder. Replace the subdomain's folder with a link:
   ```sh
   cd ~/domains/gigastacktechnology.in/public_html
   mv cms-staging cms-staging.empty
   ln -s ~/cms-staging/apps/cms/public cms-staging
   ```
   The folder name may differ; it is the one hPanel created for the subdomain. Nothing else of the
   app sits under `public_html`.
6. Create `~/cms-staging/apps/cms/.env` from `apps/cms/.env.example` with the values in section 4.1,
   then:
   ```sh
   cd ~/cms-staging/apps/cms
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force    # once: the live content, media and the three users
   php artisan storage:link
   php artisan optimize
   ```
   `db:seed` prints three one-time passwords. Keep Stephanie's; Neha's and Priya's accounts are
   demo accounts, removed before launch (section 7).
7. **Advanced → Cron Jobs**, every minute (`* * * * *`):
   ```
   /usr/bin/php /home/<user>/cms-staging/apps/cms/artisan schedule:run >> /dev/null 2>&1
   ```
   Use the PHP 8.4 binary path hPanel shows. The schedule drains the queue every minute (lead emails,
   revalidation retries), purges removed media, and runs the nightly backup (section 5).
8. Mint the website's two API tokens and keep them for section 4.2:
   ```sh
   php artisan api:token website --ability=content:read
   php artisan api:token website-enquiries --ability=enquiries:create
   ```

### 2.3 Website (Node.js app)

1. **Websites → Add website → Node.js app** (on the subdomain `staging`; production: the main domain).
2. Connect it to the GitHub repository, branch **`deploy/web-staging`** (production: **`deploy/web`**),
   with automatic deployment on push.
3. Node version: the one in `.nvmrc` (22). Install command: `npm install` (there is nothing to install).
   Build command: none or `npm run build` (it only prints "prebuilt"). Start command: `npm start`.
4. Environment variables: section 4.2, the "runtime" ones.

### 2.4 SSL

**Security → SSL**: install the free certificate on all four hostnames and turn on **Force HTTPS**.
The website sends HSTS in production (NFR-07); the CMS must only be reached over HTTPS (NFR-05).

### 2.5 GitHub

1. **Settings → Environments**: create `staging` and `production`. On `production`, add
   **Required reviewers** (whoever approves a release) and restrict it to tags `v*`.
2. In each environment add the variables and secrets of section 4.3.
3. First deploy: run **Actions → deploy-cms → Run workflow** on `main`. It pushes `deploy/cms-staging`
   but its SSH step fails until the server has the clone (2.2 step 4). Clone, finish 2.2, then run
   deploy-cms again, then **deploy-web**.

## 3. Releasing

- **Staging**: merge to `main`. The changed app(s) deploy; the run's summary links to the site.
- **Production**: from an up-to-date `main`, tag and push:
  ```sh
  git tag -a v1.0.0 -m "Launch" && git push origin v1.0.0
  ```
  Both workflows wait for the `production` approval, then deploy the CMS (with a database backup to
  the bucket before migrating) and the website.
- Only commits on `main` deploy; a tag on another branch is refused.

**If a CMS deploy fails** after `artisan down`, the CMS stays in maintenance (the website keeps serving
its cached pages). Read the job log, fix, and deploy again. To roll back, re-tag an earlier commit as
a new version (`v1.0.1` on the old commit) and deploy it. If a migration must be undone, restore the
pre-migration dump the deploy took (section 5.2) instead of running `migrate:rollback` on production.

**If a website deploy fails**, the old build keeps running. "Not serving build …" means Hostinger did
not pick up the push: open the Node.js app's deployments in hPanel.

## 4. Environment variables

### 4.1 CMS (`apps/cms/.env` on the server)

| Variable | Staging | Production |
|---|---|---|
| `APP_ENV` | `staging` | `production` |
| `APP_DEBUG` | `false` | `false` |
| `APP_URL` | `https://cms-staging.gigastacktechnology.in` | `https://cms.gigastacktechnology.in` |
| `APP_KEY` | `php artisan key:generate` | same; never copy staging's |
| `CMS_WEBSITE_URL` | `https://staging.gigastacktechnology.in` | `https://gigastacktechnology.in` |
| `REVALIDATE_SECRET` | random, 32+ characters | a different one |
| `DB_CONNECTION` | `mariadb` | `mariadb` |
| `DB_HOST`, `DB_PORT` | from hPanel (usually `localhost`, `3306`) | |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | from 2.1 | |
| `SESSION_SECURE_COOKIE` | `true` | `true` |
| `LOG_LEVEL` | `info` | `warning` |
| `MAIL_MAILER` | `smtp` | `smtp` |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME` | Hostinger email: `smtp.hostinger.com`, `465`, `smtps` | |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | the sending mailbox | |
| `MAIL_FROM_ADDRESS` | `hello@gigastacktechnology.in` | |
| `BACKUP_S3_*`, `BACKUP_ARCHIVE_PASSWORD`, `BACKUP_NOTIFY_EMAIL` | section 5 | section 5 |

Leave the rest as in `.env.example` (database queue, cache and sessions; no Redis).
After changing `.env`, run `php artisan optimize`.

### 4.2 Website

Runtime (hPanel → the Node.js app → environment variables):

| Variable | Staging | Production |
|---|---|---|
| `CMS_API_URL` | `https://cms-staging.gigastacktechnology.in/api/v1` | `https://cms.gigastacktechnology.in/api/v1` |
| `CMS_API_READ_TOKEN` | token with `content:read` | production token |
| `CMS_API_ENQUIRY_TOKEN` | token with `enquiries:create` | production token |
| `REVALIDATE_SECRET` | same as the CMS's | same as the CMS's |
| `SITE_URL` | `https://staging.gigastacktechnology.in` | `https://gigastacktechnology.in` |
| `SITE_ENV` | `staging` (noindex everywhere) | `production` |
| `TURNSTILE_SECRET_KEY` | `1x0000000000000000000000000000000AA` (Cloudflare's test key, always passes) | the real secret |

`NEXT_PUBLIC_TURNSTILE_SITE_KEY` is baked in at build time, so it is set in GitHub (4.3), not here.
Staging uses Cloudflare's test keys so the integration suite can send enquiries.

### 4.3 GitHub environments (`staging`, `production`)

| Name | Kind | Used by | Value |
|---|---|---|---|
| `SITE_URL` | variable | web | as 4.2 |
| `SITE_ENV` | variable | web | `staging` / `production` |
| `CMS_API_URL` | variable | web | as 4.2 |
| `NEXT_PUBLIC_TURNSTILE_SITE_KEY` | variable | web | staging `1x00000000000000000000AA`; production the real site key |
| `CMS_URL` | variable | cms | `https://cms-staging.gigastacktechnology.in` / `https://cms.gigastacktechnology.in` |
| `SSH_HOST`, `SSH_PORT`, `SSH_USER` | variable | cms | from 2.2 step 3 |
| `CMS_PATH` | variable | cms | `/home/<user>/cms-staging` / `/home/<user>/cms` |
| `PHP_BIN` | variable | cms | the PHP 8.4 binary, e.g. `/usr/bin/php` |
| `CMS_API_READ_TOKEN` | secret | both | the `content:read` token (build and smoke test) |
| `SSH_PRIVATE_KEY` | secret | cms | a key whose public half is in the server's `~/.ssh/authorized_keys` |
| `SSH_KNOWN_HOSTS` | secret | cms | output of `ssh-keyscan -p <port> <host>`, checked against hPanel |

Each deploy starts by checking its environment has these, and stops before building with the names of any that are missing. Only `SSH_PORT` (default `65002`) and `PHP_BIN` may be left unset. On production it also stops if `SITE_ENV` is not `production` or the Turnstile site key is a Cloudflare test key.

Create a separate key pair for GitHub Actions (`ssh-keygen -t ed25519 -C "github actions deploy"`)
and add its public half under **SSH Access → SSH keys**.

## 5. Backups and the restore drill (NFR-10)

Hostinger's own daily backups stay on as a second layer. The off-server copy is the CMS's nightly
backup to a private S3-compatible bucket (ADR 0006).

### 5.1 Set up the bucket

1. Create a private bucket with object versioning on (Backblaze B2 or Cloudflare R2), one per
   environment, or one bucket and `BACKUP_NAME` per environment.
2. Create an application key that can only read and write that bucket.
3. Set in the CMS `.env`:
   ```
   BACKUP_S3_KEY=…
   BACKUP_S3_SECRET=…
   BACKUP_S3_REGION=auto            # B2: the bucket's region, e.g. us-west-004
   BACKUP_S3_BUCKET=…
   BACKUP_S3_ENDPOINT=https://…     # B2: https://s3.<region>.backblazeb2.com  R2: https://<account>.r2.cloudflarestorage.com
   BACKUP_ARCHIVE_PASSWORD=…        # long random; also store it in the password manager, NOT only on Hostinger
   BACKUP_NOTIFY_EMAIL=…            # who hears about a failed or stale backup
   ```
4. Run one by hand and check it arrived:
   ```sh
   php artisan backup:run && php artisan backup:list
   ```
   The dump uses `mariadb-dump` (or `mysqldump`). If the run says it cannot find it, run
   `which mariadb-dump mysqldump` and add `'dump_binary_path' => '<its folder>'` to the
   `dump` array of the `mariadb` connection in `config/database.php`.

The schedule (India time): `backup:clean` 01:30, `backup:run` 02:00, `backup:monitor` 09:00. Each zip
holds the database dump (gzip, taken without locking tables) and `storage/app/public` (the uploads),
encrypted with AES-256. Retention: every backup for 7 days, then daily for 16 days, weekly for 8 weeks,
monthly for 4 months, yearly for 2 years. Only failures and backups older than a day are emailed.

### 5.2 Restore

Restoring production means: put the CMS in maintenance, restore, bring it back, refresh the website.

```sh
cd ~/cms/apps/cms
php artisan down
# 1. Download the newest (or the chosen) zip from the bucket's web console, or:
#    aws s3 cp --endpoint-url "$BACKUP_S3_ENDPOINT" s3://<bucket>/gigastack-cms/<file>.zip /tmp/restore.zip
# 2. Unpack with the archive password:
mkdir -p /tmp/restore && cd /tmp/restore && unzip -P "<BACKUP_ARCHIVE_PASSWORD>" /tmp/restore.zip
# 3. Database:
gunzip -c db-dumps/mariadb-*.sql.gz | mysql -h "$DB_HOST" -u "$DB_USERNAME" -p "$DB_DATABASE"
# 4. Uploads:
rsync -a --delete /tmp/restore/public/ ~/cms/apps/cms/storage/app/public/
cd ~/cms/apps/cms && php artisan optimize && php artisan up
# 5. Refresh every page on the website:
curl -X POST -H "x-revalidate-secret: $REVALIDATE_SECRET" -H "content-type: application/json" \
  -d '{"tags":["all"]}' https://gigastacktechnology.in/api/revalidate
rm -rf /tmp/restore /tmp/restore.zip
```

File names inside the zip follow `config/backup.php` (`db-dumps/<connection>-<database>.sql.gz` and
`public/…`); look before you run step 3.

### 5.3 The restore drill (before launch, then every quarter)

Restore **production's** newest backup into **staging**, so production is never touched:

1. Note production's counts: in the CMS, Leads (total), Case studies, Insights, Media; and the newest
   lead's reference.
2. Restore the newest production backup into the staging database and staging uploads (5.2, on
   `~/cms-staging`, against the staging database).
3. On staging, check: you can sign in; the counts and the newest lead match step 1; three media images
   open; `https://staging.gigastacktechnology.in` shows the production content after the revalidate.
4. Time it from download to the site showing the content.
5. Put staging back: `php artisan migrate:fresh --seed --force` on staging, or restore staging's own
   backup.
6. Fill in the log below and commit it.

| Date | Backup file | Downloaded → live | Counts match | Done by | Notes |
|---|---|---|---|---|---|
| | | | | | |

## 6. Checking staging

From a machine with the repository:

```sh
# Visual (< 1 % at 1440/768/390, light and dark), axe, links, keyboard and routing, against staging:
WEB_URL=https://staging.gigastacktechnology.in pnpm --filter @gigastack/web test:e2e:staging

# Publish / unpublish / slug 301 / enquiry → lead / maintenance / consent, through the real CMS:
WEB_URL=https://staging.gigastacktechnology.in CMS_URL=https://cms-staging.gigastacktechnology.in \
CMS_E2E_EMAIL=… CMS_E2E_PASSWORD=… pnpm --filter @gigastack/web test:e2e:integration
```

The integration suite needs an Administrator account kept only on staging for it (invite
`e2e@gigastacktechnology.in` on staging; never on production) and Turnstile's test keys (4.2). It
changes content and settings and puts them back; its enquiries stay in the staging inbox with the
company "E2E integration". It refuses to run against production.

Then check by hand what the suite cannot see: the lead notification email arrived in the mailbox, and
the leads CSV opens correctly in Excel.

## 7. Launch

Follow `docs/launch-checklist.md`. The CMS steps specific to launch:

```sh
# After the real Lead Manager and Content Editor have accepted their invites:
php artisan users:remove-demo --force     # removes Neha and Priya; refuses while either role has no one else

# Production API tokens: mint new ones, put them in the website's env (4.2) and the GitHub
# production secret, redeploy the website, then revoke the old ones:
php artisan api:token website --ability=content:read
php artisan api:token website-enquiries --ability=enquiries:create
php artisan tinker --execute 'App\Domain\Identity\Models\ApiClient::all()->each(fn ($c) => $c->tokens()->where("id", "<", $c->tokens()->max("id"))->delete());'
```
