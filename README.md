# NeoTrack

NeoTrack is a Symfony application for company-based user management and Zoho CRM integration. It is currently a proof of concept for connecting a company to Zoho, refreshing access tokens, and syncing contacts and leads.

## Requirements

- PHP 8.3 (8.2 or newer) with the `pdo_mysql` and `sodium` extensions
- MySQL 8
- [Composer](https://getcomposer.org/)

## Run Locally

1. Install PHP dependencies:

   ```bash
   composer install
   ```

2. Create your local environment file if it does not already exist:

   ```bash
   cp .env.example .env
   ```

   The default configuration uses MySQL 8. Start the database with Docker, or point `DATABASE_URL` at a MySQL 8 server you already run:

   ```bash
   docker compose up -d database
   ```

   The Compose service publishes MySQL on `127.0.0.1:3306` with database `neotrack`, user `neotrack`, and password `!ChangeMe!`.

3. Create the schema. A fresh MySQL database builds from one migration, including the `user` table (it was never created by the old SQLite migrations):

   ```bash
   php bin/console doctrine:migrations:migrate --no-interaction
   ```

   This replaces the previous SQLite migrations. Point `DATABASE_URL` at a new MySQL 8 database; do not run it against the old `var/data.db` file.

4. Create the Solo Baja agency (safe to run more than once):

   ```bash
   php bin/console app:agency:create-solo-baja
   ```

   Add an admin for that agency with `--admin-email` and `--admin-password`. The lead finder is created disabled.

5. Load sample data when you want the demo companies and users. This replaces existing rows, including an agency created by the previous command:

   ```bash
   php bin/console doctrine:fixtures:load --no-interaction
   ```

   This command replaces existing database data. Do not run it against data you want to keep.

6. Start the application:

   ```bash
   php -S 127.0.0.1:8000 -t public public/index.php
   ```

7. Open [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login). The application does not currently define a route for `/`.

To stop the built-in PHP server, press `Ctrl+C` in the terminal where it is running.

## Demo Users

After loading fixtures, sign in with one of these accounts:

| Email | Password | Role | Company |
| --- | --- | --- | --- |
| `admin@example.com` | `admin123` | Admin | Company ABC |
| `admin2@example.com` | `admin456` | Admin | Company XYZ |
| `user@example.com` | `user123` | User | Company ABC |
| `info@solobaja.mx` | `admin123` | Admin | Solo Baja |

`ROLE_ADMIN` is the platform admin. Those users can open the dashboard, configure agencies, and bypass or switch the tenant filter. The current Zoho integration screen is available at `/admin/integrations` after signing in as an admin.

## Environment variables

Copy `.env.example` to `.env`. Besides `APP_SECRET` and `DATABASE_URL`:

| Variable | Purpose |
| --- | --- |
| `NEOTRACK_ENCRYPTION_KEY` | Base64-encoded 32-byte key for agency secrets. Generate with `php -r "echo sodium_bin2base64(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES), SODIUM_BASE64_VARIANT_ORIGINAL), PHP_EOL;"`. The app boots when this is empty; saving a secret fails until it is set. |
| `OPENAI_API_KEY` | Platform OpenAI key. An agency may override it. |
| `SERPAPI_API_KEY` | Platform SerpAPI key. An agency may override it. |
| `OPENROUTER_API_KEY` | Platform OpenRouter key used by the Solo Baja POC. |
| `EXA_API_KEY` | Platform Exa search key used by the POC. |
| `RESEND_API_KEY` | Platform Resend key used by the POC. |
| `APOLLO_API_KEY` | Platform Apollo key. The POC does not call Apollo yet. |
| `ZOHO_CLIENT_ID`, `ZOHO_CLIENT_SECRET`, `ZOHO_REDIRECT_URI`, `ZOHO_ACCOUNTS_URL`, `ZOHO_SCOPES` | Platform Zoho OAuth app. Per-company tokens stay on `ZohoCRM`. |

Do not commit real keys.

## Multi-tenancy

`Company` is the tenant. Entities that belong to an agency implement `TenantAwareInterface` and are stored with `company_id`. A Doctrine SQL filter adds that constraint on each request:

- A signed-in user is scoped to their own company.
- `ROLE_ADMIN` bypasses the filter and can switch into one agency from the dashboard. Switching limits users, lead-finder settings, secrets, and the Zoho connection to that company.
- `CompanyVoter` (`COMPANY_VIEW`, `COMPANY_EDIT`, `COMPANY_SWITCH`) denies agency users access to another company's records. Platform admins are allowed through.

Console commands do not enable the filter. `app:agency:create-solo-baja` turns it off if a previous context left it on.

## Agency secrets

Platform API keys come from the environment. An agency can store its own value in `CompanySecret`. The value is encrypted with sodium secretbox before it is written, and EasyAdmin never shows it again (only a masked hint, and only when the secret is longer than four characters). `SecretResolver` returns the agency value when one exists and the platform value otherwise.

Zoho lead write-back is not part of this change. Per-company Zoho OAuth data is unchanged so a later write path can use the agency's connection.

## Lead finder settings

Each agency has one `CompanyLeadFinderSettings` row: enabled flag, lead types (`referrers`, `buyers`, `both`), and placeholders for markets, zones, and qualification prompt overrides. Nothing searches for prospects yet. Only `ROLE_ADMIN` can edit agencies, settings, and secrets, under `/admin/companies`, `/admin/lead-finder`, and `/admin/secrets`.

## Zoho CRM Proof Of Concept

NeoTrack uses Zoho OAuth 2.0. The application credentials are configured once in the environment; each connected company stores only its own authorization tokens, Zoho API domain, and token expiry.

1. Create a Zoho **Server-based Application** in the [Zoho API Console](https://api-console.zoho.com/).
2. Register the callback URL exactly as configured in `ZOHO_REDIRECT_URI`. For local development, use `http://127.0.0.1:8000/admin/zohocrm/callback`.
3. Set `ZOHO_CLIENT_ID` and `ZOHO_CLIENT_SECRET` in `.env`. Set `ZOHO_ACCOUNTS_URL` to the correct Zoho data center, such as `https://accounts.zoho.com` for the US or `https://accounts.zoho.eu` for the EU.
4. Sign in as the company admin, go to `/admin/integrations`, and select **Authorize Zoho CRM**.
5. Approve the Zoho consent screen. NeoTrack returns to the integration page and stores the authorization for that company.
6. Use **Sync Now** to request Contacts and Leads.

For this proof of concept, use test credentials only. Never commit real CRM credentials or secrets to `.env` or the repository.

## Tests

Run the test suite with:

```bash
php bin/phpunit
```

Tests build a temporary SQLite schema from the entity mappings. They do not require MySQL. The MySQL migration is what a real database uses.

## Project Structure

```text
src/Controller/       Web routes, dashboard, integrations, and EasyAdmin CRUD
src/Entity/           User, Company, Zoho CRM, secrets, and lead-finder settings
src/Security/         Company voter and secret encryption
src/Service/          Zoho API client, tenant lookup, and secret resolution
src/Tenant/           Tenant filter wiring for the current request
src/DataFixtures/     Demo companies and users
templates/            Twig templates
migrations/           MySQL migrations
tests/                PHPUnit tests
```
