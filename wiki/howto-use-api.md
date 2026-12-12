# 🔌 How to use the API

Everything Shay can do is available through a JSON REST API: the official [shay-frontend](https://github.com/chemel/shay-frontend) uses it, and so can your own client, script or app.

← Back to the [README](../README.md) · Previous: [Installation Guide](installation-guide.md)

---

## Table of contents

1. [Basics](#1-basics)
2. [Authentication](#2-authentication)
3. [Users](#3-users)
4. [Categories](#4-categories)
5. [Feeds](#5-feeds)
6. [Entries](#6-entries)
7. [Marking entries as read](#7-marking-entries-as-read)
8. [Unread counters](#8-unread-counters)
9. [OPML import / export](#9-opml-import--export)
10. [Errors](#10-errors)
11. [Endpoint reference](#11-endpoint-reference)

---

## 1. Basics

| | |
|---|---|
| **Base URL** | `http://127.0.0.1:8000/api` (local development) |
| **Format** | JSON: send `Accept: application/json` and `Content-Type: application/json` |
| **Authentication** | JWT bearer token on every endpoint except `/api/login` |
| **Identifiers** | UUIDs, e.g. `0193b6a2-5c1e-7d3f-9a40-2b8e1f6c7d90` |
| **Dates** | ISO 8601, e.g. `2024-03-21T15:30:00+00:00` |

> [!TIP]
> API Platform generates interactive documentation (Swagger UI) and an OpenAPI description of the API. Use the **Authorize** button with `Bearer <token>` to try the endpoints from your browser.

To keep the examples short, store the base URL in a variable:

```bash
API=http://127.0.0.1:8000/api
```

## 2. Authentication

### Get a token

```bash
curl -s -X POST "$API/login" \
  -H 'Content-Type: application/json' \
  --data '{"username":"admin","password":"admin"}'
```

```json
{ "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9..." }
```

Replace `admin` / `admin` with your own credentials. Wrong credentials return `401 Unauthorized`.

### Use the token

Send it in the `Authorization` header of every request:

```bash
TOKEN=$(curl -s -X POST "$API/login" \
  -H 'Content-Type: application/json' \
  --data '{"username":"admin","password":"admin"}' | jq -r .token)

curl -s "$API/feeds" \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer $TOKEN"
```

> [!NOTE]
> The API is **stateless**: there's no session or cookie, only the token. Tokens expire after **1 hour** by default. When you get a `401` with `Expired JWT Token`, log in again.

The examples below assume `$API` and `$TOKEN` are set.

## 3. Users

### Who am I?

```bash
curl -s "$API/users/whoami" -H "Authorization: Bearer $TOKEN"
```

```json
{ "username": "admin", "roles": ["ROLE_USER"] }
```

### Change my password

```bash
curl -s -X POST "$API/users/password/change" \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  --data '{"currentPassword":"admin","newPassword":"a-much-better-password"}'
```

Returns `204 No Content` on success. The request is rejected with `422` if:

- `currentPassword` is wrong;
- `newPassword` is shorter than 8 characters;
- `newPassword` is the same as the current one.

> [!TIP]
> User accounts are created from the command line with `php bin/console app:user-create`.

## 4. Categories

Feeds are organized into categories.

### List categories

Sorted by name, not paginated.

```bash
curl -s "$API/categories" -H "Authorization: Bearer $TOKEN"
```

```json
[
  { "id": "0193b6a2-5c1e-7d3f-9a40-2b8e1f6c7d90", "name": "News" },
  { "id": "0193b6a2-6f20-7a11-8c55-91d0e4b2a3f1", "name": "Technology" }
]
```

### Create a category

```bash
curl -s -X POST "$API/categories" \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  --data '{"name":"Science"}'
```

Returns `201 Created` with the new category. The name is required, must be 2 to 255 characters long, and must be **unique**.

### Delete a category

```bash
curl -s -X DELETE "$API/categories/{id}" -H "Authorization: Bearer $TOKEN"
```

Returns `204 No Content`, or `404` if the category doesn't exist.

## 5. Feeds

### List feeds

Sorted by title, not paginated. Each feed includes its category.

```bash
curl -s "$API/feeds" -H "Authorization: Bearer $TOKEN"
```

```json
[
  {
    "id": "0193b6a3-0a4d-7c2e-b1f7-3e9a8d5c4b21",
    "url": "https://example.com/feed.xml",
    "title": "Example Blog",
    "category": { "id": "0193b6a2-6f20-7a11-8c55-91d0e4b2a3f1", "name": "Technology" }
  }
]
```

### Subscribe to a feed

```bash
curl -s -X POST "$API/feeds" \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  --data '{"url":"https://example.com/feed.xml","category":"/api/categories/0193b6a2-6f20-7a11-8c55-91d0e4b2a3f1"}'
```

- `url` must be a valid URL and **unique** across all feeds.
- `category` references an existing category by its IRI (`/api/categories/{id}`).

The title is filled in automatically when the feed is fetched. New articles appear after the next run of `app:feed:fetch`: see [Keep feeds up to date](installation-guide.md#12-keep-feeds-up-to-date).

### Unsubscribe from a feed

Deletes the feed **and all its entries**.

```bash
curl -s -X DELETE "$API/feeds/{id}" -H "Authorization: Bearer $TOKEN"
```

Returns `204 No Content`, or `404` if the feed doesn't exist.

## 6. Entries

Entries are the articles fetched from your feeds.

### List entries

Sorted from newest to oldest, and **paginated**: 30 entries per page by default.

```bash
curl -s "$API/entries" -H "Authorization: Bearer $TOKEN"
curl -s "$API/entries?page=2" -H "Authorization: Bearer $TOKEN"
```

```json
[
  {
    "id": "0193b6a4-1b2c-7d3e-8f40-5a6b7c8d9e0f",
    "date": "2024-03-21T15:30:00+00:00",
    "permalink": "https://example.com/blog/post-1",
    "title": "My First Blog Post",
    "content": "<p>This is the content of my first blog post...</p>",
    "readed": false
  }
]
```

When a page comes back empty, you've reached the end.

> [!WARNING]
> `content` is HTML taken straight from the feed. **Sanitize it** before rendering it in a web page.

### Filter entries

| Query parameter | Effect |
|---|---|
| `feed.id={id}` | Only the entries of one feed |
| `feed.category.id={id}` | Only the entries of the feeds of one category |
| `page={n}` | Page number, starting at 1 |

```bash
# Entries of one feed
curl -s "$API/entries?feed.id=0193b6a3-0a4d-7c2e-b1f7-3e9a8d5c4b21" -H "Authorization: Bearer $TOKEN"

# Second page of a category
curl -s "$API/entries?feed.category.id=0193b6a2-6f20-7a11-8c55-91d0e4b2a3f1&page=2" -H "Authorization: Bearer $TOKEN"
```

### Get one entry

```bash
curl -s "$API/entries/{id}" -H "Authorization: Bearer $TOKEN"
```

## 7. Marking entries as read

### A single entry

Use `PATCH` with the **`application/merge-patch+json`** content type:

```bash
curl -s -X PATCH "$API/entries/{id}" \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/merge-patch+json' \
  --data '{"readed":true}'
```

Returns the updated entry. Send `{"readed":false}` to mark it as unread again.

### In bulk

Three endpoints update many entries in one request. They all take the same body:

| Field | Type | Description |
|---|---|---|
| `ids` | array of UUIDs | **Required**, 1 to 1000 identifiers |
| `readed` | boolean | Status to apply: `true` (default) or `false` |

| Endpoint | `ids` are… | Updates… |
|---|---|---|
| `POST /api/entries/readed` | entry ids | those entries |
| `POST /api/feeds/readed` | feed ids | every entry of those feeds |
| `POST /api/categories/readed` | category ids | every entry of every feed in those categories |

```bash
# Mark a few entries as read
curl -s -X POST "$API/entries/readed" \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  --data '{"ids":["0193b6a4-1b2c-7d3e-8f40-5a6b7c8d9e0f","0193b6a4-2c3d-7e4f-9051-6b7c8d9e0f1a"]}'

# "Mark all as read" for a feed
curl -s -X POST "$API/feeds/readed" \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  --data '{"ids":["0193b6a3-0a4d-7c2e-b1f7-3e9a8d5c4b21"]}'

# Mark a whole category as unread
curl -s -X POST "$API/categories/readed" \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  --data '{"ids":["0193b6a2-6f20-7a11-8c55-91d0e4b2a3f1"],"readed":false}'
```

All three return `204 No Content`. Unknown identifiers are silently ignored. An empty list, more than 1000 ids or an invalid UUID returns `422`.

## 8. Unread counters

Show unread badges in your interface:

```bash
curl -s "$API/feeds/{id}/unreads" -H "Authorization: Bearer $TOKEN"
curl -s "$API/categories/{id}/unreads" -H "Authorization: Bearer $TOKEN"
```

```json
{ "id": "0193b6a3-0a4d-7c2e-b1f7-3e9a8d5c4b21", "unreads": 42 }
```

Returns `404` if the feed or category doesn't exist.

## 9. OPML import / export

[OPML](https://en.wikipedia.org/wiki/OPML) is the standard format for moving subscriptions between RSS readers.

### Export

Downloads all categories and feeds as an OPML file:

```bash
curl -s "$API/opml/export" \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Accept: text/x-opml' \
  -o feeds.opml
```

### Import

Upload a file as `multipart/form-data`, in a field named `file`:

```bash
curl -s -X POST "$API/opml/import" \
  -H "Authorization: Bearer $TOKEN" \
  -F 'file=@subscriptions.opml'
```

```json
{ "imported": 12 }
```

`imported` is the number of feeds created. Missing categories are created. Feeds whose URL already exists, and feeds that aren't in a category, are skipped.

| Status | Meaning |
|---|---|
| `400` | The `file` field is missing, or the upload failed |
| `422` | The file isn't a valid OPML document |

> [!TIP]
> The same operations are available from the command line: `app:import-opml` and `app:export-opml`.

## 10. Errors

Errors use standard HTTP status codes, with a JSON body describing the problem:

| Status | When |
|---|---|
| `400 Bad Request` | Malformed JSON, or a missing upload |
| `401 Unauthorized` | Missing, invalid or expired token, or wrong credentials |
| `404 Not Found` | Unknown identifier |
| `422 Unprocessable Entity` | Validation failed (see `violations`) |

A validation error looks like this:

```json
{
  "title": "An error occurred",
  "detail": "name: The name must be unique",
  "status": 422,
  "violations": [
    { "propertyPath": "name", "message": "The name must be unique" }
  ]
}
```

## 11. Endpoint reference

| Method | Endpoint | Description | Success |
|---|---|---|---|
| `POST` | `/api/login` | Get a JWT token | `200` |
| `GET` | `/api/users/whoami` | Current user | `200` |
| `POST` | `/api/users/password/change` | Change password | `204` |
| `GET` | `/api/categories` | List categories | `200` |
| `POST` | `/api/categories` | Create a category | `201` |
| `DELETE` | `/api/categories/{id}` | Delete a category | `204` |
| `GET` | `/api/categories/{id}/unreads` | Unread count of a category | `200` |
| `POST` | `/api/categories/readed` | Bulk read status by category | `204` |
| `GET` | `/api/feeds` | List feeds | `200` |
| `POST` | `/api/feeds` | Subscribe to a feed | `201` |
| `DELETE` | `/api/feeds/{id}` | Unsubscribe from a feed | `204` |
| `GET` | `/api/feeds/{id}/unreads` | Unread count of a feed | `200` |
| `POST` | `/api/feeds/readed` | Bulk read status by feed | `204` |
| `GET` | `/api/entries` | List entries (paginated, filterable) | `200` |
| `GET` | `/api/entries/{id}` | Get an entry | `200` |
| `PATCH` | `/api/entries/{id}` | Update an entry's read status | `200` |
| `POST` | `/api/entries/readed` | Bulk read status by entry | `204` |
| `GET` | `/api/opml/export` | Export OPML | `200` |
| `POST` | `/api/opml/import` | Import OPML | `200` |

---

Building your own client? We'd love to hear about it: open an issue on the repository! ← [Back to the README](../README.md)
