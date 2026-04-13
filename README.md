# Translation Management System

API-first Laravel app for storing UI translations by locale, with optional tags for context.

## Setup

**Requirements:** PHP 8.2+, Composer, SQLite (default) or MySQL 8+.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
composer run dev
```

With [Laravel Herd](https://herd.laravel.com/), use `http://translation-management-system.test` and append `/api` for the API base path.

Protected routes use Sanctum: register or log in, then send `Authorization: Bearer {token}`. API routes live under `/api/v1`.

**Tests and style:**

```bash
composer test
composer run lint:test    # PSR-12 via Laravel Pint (use `composer run lint` to fix)
```

For code coverage (`composer run test:coverage`), install **PCOV** or **Xdebug**.

**Optional — large local datasets:**

```bash
php artisan translations:bulk-seed 100000 --chunk=2000
```

**API contract:** [`openapi/openapi.yaml`](openapi/openapi.yaml) (also served at `GET /openapi.yaml`).

## Endpoints

All paths are prefixed with **`/api/v1`**. Auth routes use the `throttle:auth` limiter; other routes use `throttle:api`.

**Public**

| Method | Path | Notes |
|--------|------|--------|
| `POST` | `/auth/register` | Returns a Sanctum token |
| `POST` | `/auth/login` | Returns a Sanctum token |
| `GET` | `/translations/export` | Streamed locale → key → value JSON for SPAs |
| `GET` | `/translations/export-with-metadata` | Export including tags and `updated_at` per row |
| `GET` | `/translations/locales` | Supported locales and default |
| `GET` | `/translations/search` | Query: `locale`, `key`, `content`, `tags[]` (AND), `per_page`, `page` |

**Bearer token** (`Authorization: Bearer {token}`)

| Method | Path | Notes |
|--------|------|--------|
| `POST` | `/auth/logout` | Revokes current token |
| `GET` | `/user` | Current user (`id`, `name`, `email`, `created_at`) |
| `POST` | `/translations` | Create / upsert by `key` + `locale` |
| `GET` | `/translations/{id}` | Single translation by numeric id |
| `PUT` | `/translations/{id}` | Update |
| `DELETE` | `/translations/{id}` | Soft delete |

## Design choices

- **Locales in config, not schema** — Supported codes live in `config/supported_locales.php`, so new languages do not require migrations.
- **Tags as many-to-many** — `tags` and `tag_translation` (alphabetical pivot name); search with multiple tags uses AND semantics via a single subquery (`GROUP BY` / `HAVING COUNT(DISTINCT slug) = n`) instead of deep `whereHas` chains.
- **Slim controllers, domain in services** — Validation stays in Form Requests; `TranslationController` depends on `TranslationServiceContract`, with `TranslationService` bound in `AppServiceProvider` for testability and a clear boundary.
- **No translation CRUD packages** — Persistence, search, and export use Eloquent / the query builder only (core Laravel + Sanctum).
- **Export for SPAs** — JSON export streams with `cursor()` to limit memory; `ETag` and `Last-Modified` come from aggregates so clients and CDNs can revalidate; `Cache-Control` / `CDN-Cache-Control` favor edge caching without long-lived stale browser copies.
- **Auth and hardening** — Sanctum personal access tokens on mutating routes; stricter throttling on auth endpoints; security headers middleware; production-oriented password rules and optional token expiry (see `.env.example` and `config/sanctum.php`).
- **Request `locale` field** — Form requests read `$this->input('locale')` because the request object’s `locale` property is reserved for the application locale.
