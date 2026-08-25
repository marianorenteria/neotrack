# NeoTrack

NeoTrack is a Symfony application for company-based user management and Zoho CRM integration. It is currently a proof of concept for connecting a company to Zoho, refreshing access tokens, and syncing contacts and leads.

## Requirements

- PHP 8.2 or newer with the `pdo_sqlite` and `sqlite3` extensions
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

   The default configuration uses SQLite at `var/data.db`.

3. Create or update the database schema:

   ```bash
   php bin/console doctrine:migrations:migrate --no-interaction
   ```

4. Load sample data when starting from an empty database:

   ```bash
   php bin/console doctrine:fixtures:load --no-interaction
   ```

   This command replaces existing database data. Do not run it against data you want to keep.

5. Start the application:

   ```bash
   php -S 127.0.0.1:8000 -t public public/index.php
   ```

6. Open [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login). The application does not currently define a route for `/`.

To stop the built-in PHP server, press `Ctrl+C` in the terminal where it is running.

## Demo Users

After loading fixtures, sign in with one of these accounts:

| Email | Password | Role | Company |
| --- | --- | --- | --- |
| `admin@example.com` | `admin123` | Admin | Company ABC |
| `admin2@example.com` | `admin456` | Admin | Company XYZ |
| `user@example.com` | `user123` | User | Company ABC |
| `info@solobaja.mx` | `admin123` | Admin | Solo Baja |

Admin users can access the dashboard and integration pages. The current Zoho integration screen is available at `/admin/integrations` after signing in as an admin.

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

## Project Structure

```text
src/Controller/       Web routes, dashboard, and integrations
src/Entity/           User, Company, and Zoho CRM persistence models
src/Service/          Zoho API client and token refresh logic
src/DataFixtures/     Demo companies and users
templates/            Twig templates
migrations/           Database migrations
tests/                PHPUnit tests
```
