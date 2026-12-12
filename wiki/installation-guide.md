# 📦 Installation Guide

This guide takes you from a fresh clone to a running Shay API, ready for a frontend such as the official [shay-frontend](https://github.com/chemel/shay-frontend).

← Back to the [README](../README.md) · Next: [How to use the API](howto-use-api.md)

---

## Table of contents

1. [Prerequisites](#1-prerequisites)
2. [Clone the repository](#2-clone-the-repository)
3. [Install PHP dependencies](#3-install-php-dependencies)
4. [Start the database](#4-start-the-database)
5. [Configure the environment](#5-configure-the-environment)
6. [Create the database schema](#6-create-the-database-schema)
7. [Generate the JWT keys](#7-generate-the-jwt-keys)
8. [Create a user and load starter feeds](#8-create-a-user-and-load-starter-feeds)
9. [Fetch the feeds](#9-fetch-the-feeds)
10. [Start the server](#10-start-the-server)
11. [Connect a frontend](#11-connect-a-frontend)
12. [Keep feeds up to date](#12-keep-feeds-up-to-date)
13. [Going to production](#13-going-to-production)
14. [Troubleshooting](#14-troubleshooting)

---

## 1. Prerequisites

| Tool | Version | Notes |
|---|---|---|
| [PHP](https://www.php.net/) | **8.2+** | with the `ctype`, `iconv`, `openssl` and `pdo_pgsql` extensions |
| [Composer](https://getcomposer.org/) | 2.x | PHP dependency manager |
| [Docker](https://www.docker.com/) + Docker Compose | recent | runs the PostgreSQL database |
| [Symfony CLI](https://symfony.com/download) | recent | optional, but the easiest way to run the local web server |

Check your setup:

```bash
php -v
php -m | grep -E 'ctype|iconv|openssl|pdo_pgsql'
composer --version
docker compose version
symfony check:requirements   # if you installed the Symfony CLI
```

## 2. Clone the repository

```bash
git clone https://github.com/chemel/shay-backend.git
cd shay-backend
```

## 3. Install PHP dependencies

```bash
composer install
```

This also installs the development tools (fixtures, web profiler, maker bundle…).

## 4. Start the database

Shay uses **PostgreSQL 16**, provided by Docker Compose. Start only the database service:

```bash
docker compose up -d database
```

In development, [`compose.override.yaml`](../compose.override.yaml) exposes PostgreSQL on `127.0.0.1:5432`, which matches the default `DATABASE_URL`.

Default credentials (defined in [`compose.yaml`](../compose.yaml)):

| Variable | Default |
|---|---|
| `POSTGRES_DB` | `app` |
| `POSTGRES_USER` | `symfony` |
| `POSTGRES_PASSWORD` | `symfony` |

> [!NOTE]
> Running `docker compose up -d` without a service name also starts a **FrankenPHP** container on ports 80 and 443. You don't need it for local development with the Symfony CLI. If those ports are already in use, it will fail to start.

## 5. Configure the environment

The default values live in [`.env`](../.env). **Don't edit this file.** Put your overrides in a `.env.local` file instead: git ignores it.

```bash
touch .env.local
```

The main variables:

| Variable | Default | Purpose |
|---|---|---|
| `APP_ENV` | `dev` | `dev` or `prod` |
| `APP_SECRET` | *(set)* | Symfony secret: change it in production |
| `DATABASE_URL` | `postgresql://symfony:symfony@127.0.0.1:5432/app?serverVersion=16&charset=utf8` | Database connection |
| `CORS_ALLOW_ORIGIN` | `^https?://(localhost\|127\.0\.0\.1)(:[0-9]+)?$` | Regex of the origins allowed to call the API (your frontend) |
| `JWT_SECRET_KEY` | `%kernel.project_dir%/config/jwt/private.pem` | Private key used to sign tokens |
| `JWT_PUBLIC_KEY` | `%kernel.project_dir%/config/jwt/public.pem` | Public key used to verify tokens |
| `JWT_PASSPHRASE` | *(set)* | Passphrase of the private key |

For a standard local setup, the defaults work as they are.

## 6. Create the database schema

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:schema:update --force
```

## 7. Generate the JWT keys

The API authenticates users with JSON Web Tokens. Generate the key pair: it's written to `config/jwt/` and git ignores it.

```bash
php bin/console lexik:jwt:generate-keypair
```

> [!IMPORTANT]
> The keys are encrypted with `JWT_PASSPHRASE`. If you change the passphrase later, regenerate the keys with `--overwrite`.

## 8. Create a user and load starter feeds

You have two options.

### Option A: one command (recommended)

`app:app-init` creates the first user **and** loads a starter set of categories and feeds. It's idempotent: it skips each step if users or categories already exist.

```bash
php bin/console app:app-init --username=admin --password='choose-a-strong-password'
```

> [!WARNING]
> Without options, the user is `admin` / `admin`. Fine for local testing, never for a public instance.

### Option B: step by step

```bash
# Load the starter categories and feeds (dev only; this purges the database first)
php bin/console doctrine:fixtures:load

# Create a user interactively
php bin/console app:user-create
```

### Bring your own subscriptions

Already using another RSS reader? Export your subscriptions as OPML and import them:

```bash
php bin/console app:import-opml path/to/subscriptions.opml
```

You can export them again at any time:

```bash
php bin/console app:export-opml feeds.opml
```

## 9. Fetch the feeds

Download the first articles:

```bash
php bin/console app:feed:fetch
```

Each feed URL is printed as it's fetched.

## 10. Start the server

```bash
symfony serve -d
```

The API is now available at **http://127.0.0.1:8000/api**. Open it in a browser to explore the interactive API documentation (Swagger UI).

<details>
<summary>No Symfony CLI? Use PHP's built-in server</summary>

```bash
php -S 127.0.0.1:8000 -t public
```

</details>

Check that authentication works:

```bash
curl -s -X POST \
  -H 'Content-Type: application/json' \
  --data '{"username":"admin","password":"admin"}' \
  http://127.0.0.1:8000/api/login
```

You should get back a `{"token": "..."}` response. See [How to use the API](howto-use-api.md) for the next steps.

## 11. Connect a frontend

Shay works with any frontend that speaks HTTP. The official one is **[shay-frontend](https://github.com/chemel/shay-frontend)**: follow its README and point it to your API URL (e.g. `http://127.0.0.1:8000`).

Browsers block cross-origin requests unless the API allows them. By default, Shay accepts any origin on `localhost` or `127.0.0.1` (any port), so a local frontend works out of the box.

If your frontend runs on another host, allow it in `.env.local`:

```dotenv
CORS_ALLOW_ORIGIN='^https://reader\.example\.com$'
```

## 12. Keep feeds up to date

Feeds aren't fetched automatically by the web server. Pick one of these methods:

**Daemon mode** fetches the feeds every 20 seconds, which is handy during development:

```bash
php bin/console app:feed:fetch --daemon
```

**Cron job** is recommended on a server. For example, every 10 minutes:

```cron
*/10 * * * * cd /path/to/shay-backend && php bin/console app:feed:fetch --env=prod >> var/log/feed-fetch.log 2>&1
```

## 13. Going to production

A short checklist for a public instance:

1. **Secrets:** set a new `APP_SECRET` and `JWT_PASSPHRASE`, and a strong database password (in `.env.local` or as real environment variables).
2. **Environment:** set `APP_ENV=prod`.
3. **Dependencies:**
   ```bash
   composer install --no-dev --optimize-autoloader
   composer dump-env prod
   ```
4. **Schema and keys:**
   ```bash
   php bin/console doctrine:schema:update --force
   php bin/console lexik:jwt:generate-keypair
   ```
5. **First user:** `php bin/console app:app-init --username=... --password=...`
6. **Cache:** `php bin/console cache:clear`
7. **CORS:** set `CORS_ALLOW_ORIGIN` to your frontend's domain only.
8. **Feeds:** set up the cron job from [step 12](#12-keep-feeds-up-to-date).
9. **HTTPS:** serve the API over HTTPS. The FrankenPHP image in [`compose.yaml`](../compose.yaml) handles it for you through Caddy.

## 14. Troubleshooting

<details>
<summary><code>SQLSTATE[08006] Connection refused</code></summary>

The database isn't running or isn't reachable on port 5432. Check it with `docker compose ps` and make sure `compose.override.yaml` is present (it exposes the port).

</details>

<details>
<summary><code>could not find driver</code></summary>

The `pdo_pgsql` PHP extension is missing. Install it (e.g. `sudo apt install php8.2-pgsql`, or `pecl`/Homebrew depending on your system).

</details>

<details>
<summary><code>Unable to load key</code> or <code>Invalid JWT Token</code></summary>

The JWT keys are missing or don't match `JWT_PASSPHRASE`. Regenerate them:

```bash
php bin/console lexik:jwt:generate-keypair --overwrite
```

Then log in again to get a new token.

</details>

<details>
<summary>The frontend shows a CORS error</summary>

The frontend's origin doesn't match `CORS_ALLOW_ORIGIN`. Update the regex in `.env.local`, then clear the cache with `php bin/console cache:clear`.

</details>

<details>
<summary>No articles show up</summary>

Feeds are only fetched when `app:feed:fetch` runs. Run it manually, or set up [daemon mode or a cron job](#12-keep-feeds-up-to-date).

</details>

---

🎉 **You're all set!** Continue with [How to use the API](howto-use-api.md), or go back to the [README](../README.md).
