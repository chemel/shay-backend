<div align="center">

# 📰 Shay — Backend

**A fast, self-hosted RSS news reader API built with Symfony & API Platform.**

Bring your own frontend. Keep your feeds. Own your data.

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Symfony](https://img.shields.io/badge/Symfony-7.4-000000?logo=symfony&logoColor=white)](https://symfony.com/)
[![API Platform](https://img.shields.io/badge/API%20Platform-4.x-38A9B4)](https://api-platform.com/)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white)](https://www.postgresql.org/)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

[Installation](wiki/installation-guide.md) · [API usage](wiki/howto-use-api.md) · [Official frontend](https://github.com/chemel/shay-frontend)

</div>

---

## ✨ What is Shay?

Shay is the backend of a modern RSS reader. It subscribes to your feeds, fetches new articles, keeps track of what you've read, and exposes everything through a clean, JWT-secured **REST API**.

It doesn't come with a user interface — and that's by design.

## 🔌 One backend, any frontend

Shay is **frontend-agnostic**. Because everything goes through a documented HTTP API, you can plug in whatever client you like:

- 🖥️ a web app (React, Vue, Svelte, Angular…)
- 📱 a mobile or desktop app
- ⌨️ a CLI tool or a script
- 🤖 your own automations

> [!TIP]
> **The official frontend is [shay-frontend](https://github.com/chemel/shay-frontend).**
> It's the recommended way to use Shay and is built for this API. Install it next to this backend and you're ready to read.

## 🚀 Features

- 📡 **Feed management**: subscribe to and remove RSS/Atom feeds, organized into categories
- 🔄 **Automatic fetching**: articles are fetched and parsed with [SimplePie](https://simplepie.org/)
- ✅ **Read tracking**: mark entries as read one by one, or in bulk by entry, feed or category
- 🔢 **Unread counters**: per feed and per category
- 📥 **OPML import / export**: move your subscriptions in and out of any other reader
- 🔐 **JWT authentication**, with multiple users and password change
- 📖 **Self-documented API**, powered by API Platform (OpenAPI / Swagger UI at `/api`)
- 🐳 **Docker-ready**: FrankenPHP + PostgreSQL via Docker Compose

## ⚡ Quick start

```bash
git clone https://github.com/chemel/shay-backend.git
cd shay-backend
composer install
docker compose up -d

php bin/console doctrine:database:create
php bin/console doctrine:schema:update --force
php bin/console lexik:jwt:generate-keypair
php bin/console app:user-create

symfony serve
```

Then open **http://localhost:8000/api** to browse the interactive API docs.

👉 See the full **[Installation Guide](wiki/installation-guide.md)** for the details, including fixtures and the first feed fetch.

## 🧭 API at a glance

| Resource | Endpoints |
|---|---|
| 🔑 Auth | `POST /api/login` · `GET /api/users/whoami` · `POST /api/users/password/change` |
| 🗂️ Categories | `GET/POST /api/categories` · `DELETE /api/categories/{id}` · `GET /api/categories/{id}/unreads` · `POST /api/categories/readed` |
| 📡 Feeds | `GET/POST /api/feeds` · `DELETE /api/feeds/{id}` · `GET /api/feeds/{id}/unreads` · `POST /api/feeds/readed` |
| 📰 Entries | `GET /api/entries` · `GET/PATCH /api/entries/{id}` · `POST /api/entries/readed` |
| 📦 OPML | `GET /api/opml/export` · `POST /api/opml/import` |

👉 Examples with `curl` are in **[How to use the API](wiki/howto-use-api.md)**.

## 🛠️ Console commands

| Command | Description |
|---|---|
| `app:feed:fetch` | Fetch new entries from all feeds (run it from a cron job) |
| `app:user-create` | Create a user account |
| `app:import-opml` | Import subscriptions from an OPML file |
| `app:export-opml` | Export subscriptions to an OPML file |
| `app:app-init` | Initialize the app: create the first user and load starter categories and feeds |

## 📚 Documentation

All documentation lives in the [`wiki/`](wiki/) folder:

| Page | Description |
|---|---|
| 📦 [Installation Guide](wiki/installation-guide.md) | Set up a development environment step by step |
| 🔌 [How to use the API](wiki/howto-use-api.md) | Authenticate and call the API with `curl` |

## 🧱 Tech stack

[Symfony 7.4](https://symfony.com/) · [API Platform 4](https://api-platform.com/) · [Doctrine ORM 3](https://www.doctrine-project.org/) · [LexikJWTAuthenticationBundle](https://github.com/lexik/LexikJWTAuthenticationBundle) · [SimplePie](https://simplepie.org/) · [FrankenPHP](https://frankenphp.dev/) · [PostgreSQL](https://www.postgresql.org/)

## 🤝 Contributing

Issues and pull requests are welcome! If you build your own frontend for Shay, let us know: we'd love to list it here.

## 📄 License

Shay is released under the [MIT License](LICENSE).
