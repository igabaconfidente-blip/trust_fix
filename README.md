# TrustFix Backend

Laravel REST API for technician registration and approval, service discovery, requests, quotations, bookings and reviews.

## Requirements
- PHP 8.0+
- Composer
- MySQL 5.7+ or MariaDB

## Setup
1. Create `trust_fix_db`.
2. Copy `.env.example` to `.env` and configure MySQL credentials.
3. Run `composer install`.
4. Run `php artisan key:generate`.
5. Run `php artisan migrate`.
6. Run `php artisan serve`.

Local API base URL: **`http://127.0.0.1:8000/api/v1`**.

## Authentication
Register with `POST /auth/register-client` or `POST /auth/register-technician`, then obtain a bearer token with `POST /auth/login`. Send `Authorization: Bearer <token>` on protected endpoints.

## Core endpoints
- `POST /auth/register-client`
- `POST /auth/register-technician`
- `POST /auth/login`
- `POST /auth/logout`
- `GET /me`
- `GET/POST/PATCH/DELETE /admin/...`
- `GET /sectors`
- `GET /sectors/{id}/technicians`
- `POST /service-requests`
- `GET /service-requests`
- `POST /service-requests/{id}/quotation`
- `POST /quotations/{id}/accept`
- `POST /bookings/{id}/review`
- `GET/PATCH /notifications`
- `POST /technician/availability`
- `POST /technician/availability-blocks`
- `PATCH /bookings/{id}/status`
- `POST /bookings/{id}/cancel`

See `openapi.yaml` for the API documentation.

## Railway deployment

The repository includes a `Dockerfile` and `railway.toml` for Railway.

1. Create a Railway project and add a MySQL database plugin.
2. Deploy this repository as the application service.
3. Set at least these application variables:
   - `APP_KEY`: generate with `php artisan key:generate --show`
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://<your-railway-domain>`
   - `DB_CONNECTION=mysql`
   - either `DATABASE_URL=<mysql connection URL>` or `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`
4. Run migrations once through Railway Shell:

   ```sh
   php artisan migrate --force
   ```

5. For a deployment with existing data, use the normal Laravel migration and seeding/restore process instead of recreating the database.

Railway should route HTTP to the service port exposed by `PORT`. The Docker start command runs Laravel's server on `0.0.0.0:$PORT`. Database variables may be linked directly from the MySQL plugin, depending on the plugin variable names exposed in Railway.
