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
