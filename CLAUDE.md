# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with
code in this repository.

## Project Overview

Organizer is a Laravel 13 web application for tracking physical storage boxes.
Users manage boxes (auto-numbered), organize them into hierarchical locations,
and categorize them by box model (make/model/size/color).

Data can be exported and imported in JSON, XML, and YAML format, using the
app's "full" export capability.

Data can also be exported in a "simple" export, which is easier for humans to
read, but cannot be reimported into the app.  This simple export supports CSV,
JSON, ODS, XML, XLSX, and YAML formats.

## Commands

### Setup

```bash
composer install
./artisan key:generate
./artisan migrate
```

### Running

```bash
composer go     # Flush caches and start PHP dev server on localhost:8000
```

### Manage Users

```bash
./artisan user:add email@example.com
```

### Box and Location Helper Tools

```bash
./artisan box:list
./artisan box:move
./artisan location:list
```

### Data Export and Import Tools

```bash
./artisan data:export --format=json --type=full
./artisan data:import filename.json
```

### Database

```bash
./artisan migrate         # Apply migrations
./artisan migrate:fresh   # Drop and recreate database
```

### Dev Tools

```bash
# All of these commands can take one or more filenames or directories on the
# command line, to narrow the scope of their execution

composer phpstan    # Static Analysis
composer phpcs      # Check Code Style
composer phpcbf     # Fix Code Style
composer rector     # Show Opportunities for Automatic Refactoring
composer test       # Run unit tests

# Direct access tools

vendor/bin/rector   # Do Automatic Refactoring
vendor/bin/phpunit --filter <pattern> # Run unit tests matching a given pattern
```

## Architecture

**Stack:** Laravel 13 + Eloquent ORM + Blade + Bootstrap 5.3 (CDN). No JS build pipeline — no package.json, no webpack.

**Session storage:** Redis (`ext-redis`). Sessions require a running Redis instance. Session driver configured via `SESSION_DRIVER=redis` in `.env`.

**Routing:** Explicit route definitions in `routes/web.php` using named routes. All authenticated routes are grouped under the `auth` middleware.

**Model base class:** All models extend `App\Models\BaseModel`, which extends `Illuminate\Database\Eloquent\Model` and applies `SoftDeletes`. `$timestamps = true` is the Eloquent default. Models implement `App\Models\ModelInterface`.

**Auto box numbering:** `Box::booted()` registers a `creating` event that sets `box_number` to `Box::withTrashed()->max('box_number') + 1`. `withTrashed()` preserves number continuity across soft-deleted boxes.

**Hierarchical locations:** `Location` is self-referential (`parent_location_id` foreign key). `getDisplayLabel()` walks the parent chain via `parentWalker()` to produce labels like "Home - Garage - Wire Rack" and guards against circular hierarchies in `setParentLocation()`.

**Export/Import:** `ExportService` has two modes — "simple" (box list only, via PHPSpreadsheet or Symfony Serializer) and "full" (all entities via Symfony Serializer into an `ExportContainer`). `symfony/serializer` and `symfony/yaml` are retained as standalone Composer packages (no Symfony framework). `ImportService` refuses to import if any entities already exist. Full exports use camelCase keys (via `BaseModel::getData()`), with foreign keys named after the relation (e.g. `boxModel`, `location`, `parentLocation`). `ExportContainerDenormalizer` reads camelCase keys and falls back to snake_case column names for older exports. Spreadsheet exports bind text as strings, so nothing is evaluated as a formula; CSV has no cell types, so `escapeFormula()` prefixes formula-like text with a single quote there instead. `data:dump` runs every configured export even if one fails, then exits non-zero, which the scheduler logs.

**Export API:** `GET /api/export?type=…&format=…` (`routes/api.php`) reuses `ExportRequest` and `ExportService`. It has no session; `VerifyExportToken` middleware checks an `Authorization: Bearer` header against `EXPORT_API_TOKEN` (`config('custom.export_api.token')`) and rejects everything when that is empty. Throttled to 5 requests/minute. Responses send `Cache-Control: no-store, private` so Cloudflare does not cache them. API errors render as JSON. `config/cors.php` turns CORS off, so browsers on other sites cannot read API responses.

**Login throttling:** `POST /login` uses the `login` rate limiter defined in `AppServiceProvider`: 3/minute per IP and 5/minute per email, configured under `custom.throttling.login` in `config/custom.php`. The email limit is the backstop if the client IP is forged or rotated. `POST /profile` checks the current password, so it uses the `password-change` limiter: 5/minute per user, configured under `custom.throttling.password_change`. Failed logins are padded to `auth.timebox_duration`, which must stay longer than a password check in production, or response times reveal which emails have accounts.

**Password policy:** Set once with `Password::defaults()` in `AppServiceProvider`, and used by the profile form and `user:add`: a minimum length from `custom.password.min` in `config/custom.php`, and not in a known breach. The breach check calls `api.pwnedpasswords.com`, sending only the first five characters of the SHA-1 hash, and passes if the service is unreachable. Tests must fake it with `Http::fake()`.

**Proxies:** `App\Http\Middleware\TrustProxies` replaces the framework's middleware. `config/trustedproxy.php` reads `TRUSTED_PROXIES` and `TRUSTED_PROXY_CLIENT_IP_HEADER`. With neither set, the framework trusts all proxies on Laravel Cloud (also Forge and Vapor), and Laravel Cloud uses `CF-Connecting-IP` as the visitor's IP. When moving to another host behind a proxy, set `TRUSTED_PROXIES`, or every visitor shares the proxy's IP.

**Content Security Policy:** `App\Http\Middleware\ContentSecurityPolicy` is prepended to the `web` group (so it also covers auth redirects and CSRF errors); API routes get no CSP. Directives live under `custom.csp.directives` in `config/custom.php`. `CSP_REPORT_ONLY=true` sends `Content-Security-Policy-Report-Only` instead, which `.env.example` uses for local development (Laravel's debug error pages need inline scripts). The policy has no `'unsafe-inline'`, so views and AJAX-loaded partials must not use inline `<script>`, `<style>`, `on*=` handlers, or `style=""` attributes; put behavior in `public/assets/organizer.js` and styles in `public/assets/organizer.css`. Fonts may also come from `cdnjs.cloudflare.com`, and avatar images from `www.gravatar.com`. The middleware adds a random `'nonce-…'` to `script-src` and `style-src` on every response, set before the page renders. Neither lists cdnjs, so `<script>` and `<link rel="stylesheet">` tags for other sites need `nonce="{{ Vite::cspNonce() }}"` (this works without a Vite build). Cloudflare's Bot Fight Mode (JavaScript Detections) reads it from the header and puts it on the inline script it injects.

**Form validation:** Laravel Form Requests (`app/Http/Requests/`) replace Symfony Form Types. Blade templates contain plain HTML forms.

**Migrations:** Live in `database/migrations/`. Four migrations represent the final schema. A fifth copies data from the singular tables left by the Symfony version of the app into the plural tables, when needed.

## Key Configuration Notes

- **Environment files:** No `.env` is committed. `.env.example` is intentionally set up for getting a local copy running (`APP_ENV=local`, `APP_DEBUG=true`); copy it to `.env` to start. `config/app.php` falls back to `production` with debug off when these values are unset.
- **Production** runs on Laravel Cloud, and its settings are managed there as environment variables, not in this repository.
- Security: all routes require authentication except `/login`, `/logout`, and `/about`. Enforced via `auth` middleware on a route group in `routes/web.php`. `/api/export` uses bearer-token auth instead (see Export API).
- PHPCS uses `outsanity/phpcs` which enforces alphabetically sorted methods and properties.
- `rector.php` targets PHP 8.3.
