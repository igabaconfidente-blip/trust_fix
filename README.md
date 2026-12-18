# TrustFix Backend

TrustFix is a Laravel REST API that connects clients with approved technicians, manages service requests and quotations, records bookings and reviews, and provides role-based administration.

## Assessment Information

- **Institution:** Rwanda Polytechnic - Kigali College
- **Module:** ITLAD701 - API Development
- **Assessment:** Practical Project - API Development
- **Project:** TrustFix Backend
- **Framework:** Laravel 9
- **Language:** PHP 8
- **Database:** MySQL/MariaDB

This README addresses Tasks 1, 2, 3, 4, 5, 7 and 8 from the API Development final practical assessment document. The document supplied for this project does not contain a numbered Task 6.

## 1. Problem Identification and Requirements Analysis

### Real-world problem

Clients can find it difficult to locate reliable technicians, verify qualifications or availability, request services, agree on prices and track work. Technicians also need a structured way to receive and respond to requests. TrustFix provides a backend workflow for technician applications, sector-based discovery, service requests, quotations, bookings, reviews and notifications.

### Objectives

- Make approved technicians discoverable by service sector.
- Support client and technician account registration and authentication.
- Let technicians manage an application and availability.
- Give clients a structured workflow to request a service and accept or decline quotations.
- Support booking, status changes, cancellation and customer reviews.
- Provide administrator review and account-management capabilities.
- Produce consistent, validated, documented and secured API responses.

### Intended users

- **Clients:** request services, review quotations, manage bookings and submit reviews.
- **Technicians:** submit applications, manage availability, respond to requests and provide quotations.
- **Administrators:** review technician applications, manage users and maintain service sectors.

### Functional requirements

- Register and authenticate clients and technicians.
- Submit technician applications for administrator approval.
- List, create, update and delete service sectors.
- Discover sectors and approved technicians.
- Create and manage service requests.
- Create quotations and allow clients to accept or decline them.
- Create and manage bookings, cancellations and reviews.
- Manage technician availability and unavailable periods.
- List and mark notifications as read.
- Restrict actions by authenticated identity and role.

## 2. Database Design and Implementation

### RDBMS

The project uses MySQL/MariaDB through Laravel Eloquent. The database connection is established with environment variables and Laravel's database configuration.

### ERD

The following diagram summarizes the main relationships implemented by the migrations:

```mermaid
erDiagram
    USERS ||--o| TECHNICIAN_PROFILES : owns
    USERS ||--o{ SERVICE_REQUESTS : "client or technician"
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ AUDIT_LOGS : acts
    TECHNICIAN_PROFILES ||--o{ TECHNICIAN_DOCUMENTS : has
    TECHNICIAN_PROFILES ||--o{ TECHNICIAN_SERVICES : offers
    TECHNICIAN_PROFILES ||--o{ TECHNICIAN_AVAILABILITY : schedules
    TECHNICIAN_PROFILES ||--o{ AVAILABILITY_BLOCKS : has
    SERVICE_SECTORS ||--o{ TECHNICIAN_SERVICES : categorizes
    SERVICE_SECTORS ||--o{ SERVICE_REQUESTS : categorizes
    SERVICE_REQUESTS ||--o| QUOTATIONS : receives
    SERVICE_REQUESTS ||--o| BOOKINGS : creates
    BOOKINGS ||--o| REVIEWS : receives

    USERS {
        bigint id PK
        string email UK
        string password
        enum role
        enum account_status
    }
    TECHNICIAN_PROFILES {
        bigint id PK
        bigint user_id FK
        enum application_status
    }
    SERVICE_SECTORS {
        bigint id PK
        string name UK
    }
    SERVICE_REQUESTS {
        bigint id PK
        bigint client_id FK
        bigint technician_id FK
        bigint sector_id FK
        enum status
    }
    QUOTATIONS {
        bigint id PK
        bigint request_id FK
        decimal amount
        enum status
    }
    BOOKINGS {
        bigint id PK
        bigint request_id FK
        bigint client_id FK
        bigint technician_id FK
        enum status
    }
```

### Tables and constraints

The migrations implement primary keys, foreign keys, unique constraints and cascading/null-delete behavior. Main tables include:

- `users`
- `technician_profiles`
- `technician_documents`
- `service_sectors`
- `technician_services`
- `service_requests`
- `quotations`
- `bookings`
- `reviews`
- `notifications`
- `audit_logs`
- `technician_availability`
- `availability_blocks`
- Laravel authentication/support tables

Database definitions are in [database/migrations](/D:/xampp/htdocs/trust_fix/database/migrations). The main TrustFix schema is [2026_12_17_000000_create_trustfix_tables.php](/D:/xampp/htdocs/trust_fix/database/migrations/2026_12_17_000000_create_trustfix_tables.php). Availability and cancellation fields are defined in [2026_12_17_000001_add_availability_and_cancellation_fields.php](/D:/xampp/htdocs/trust_fix/database/migrations/2026_12_17_000001_add_availability_and_cancellation_fields.php).

## 3. API Design and Development

### Technology

- Laravel 9 REST API
- PHP 8
- Laravel Sanctum bearer tokens
- Eloquent ORM
- MySQL/MariaDB
- Swagger/OpenAPI

API routes are organized under `/api/v1` in [routes/api.php](/D:/xampp/htdocs/trust_fix/routes/api.php). Controllers are under [app/Http/Controllers/Api/V1](/D:/xampp/htdocs/trust_fix/app/Http/Controllers/Api/V1), models under [app/Models](/D:/xampp/htdocs/trust_fix/app/Models), middleware under [app/Http/Middleware](/D:/xampp/htdocs/trust_fix/app/Http/Middleware), and migrations/seeders under [database](/D:/xampp/htdocs/trust_fix/database).

### Endpoint groups

| Area | Main endpoints |
| --- | --- |
| Authentication | `POST /auth/register-client`, `POST /auth/register-technician`, `POST /auth/login`, `POST /auth/logout` |
| Current user | `GET /me`, `PATCH /me` |
| Administration | `GET /admin/technician-applications`, `GET/PATCH` application endpoints, `GET/PATCH /admin/users`, `POST/PUT/DELETE /admin/sectors` |
| Discovery | `GET /sectors`, `GET /sectors/{sector}`, `GET /sectors/{sector}/technicians`, `GET /technicians/{user}`, `GET /technicians/{user}/availability`, `GET /technicians/{user}/reviews` |
| Requests/quotations | `POST/GET /service-requests`, request accept/decline, technician quotation, client quotation accept/decline |
| Bookings/reviews | `GET /bookings`, booking status/cancellation/review endpoints |
| Notifications | `GET /notifications`, `PATCH /notifications/{notification}/read` |
| Availability | technician availability and availability-block endpoints |

Use `php artisan route:list` for the exact current route set.

### HTTP methods and CRUD

The API uses appropriate REST methods and resource actions:

- `POST` for registration, login and resource creation/actions.
- `GET` for reads and discovery.
- `PATCH` for partial updates and state changes.
- `PUT` for sector replacement.
- `DELETE` for sector removal.

Administrator sector operations demonstrate CRUD. Create, read and update operations are also used across users, applications, requests, quotations, bookings and availability.

### Status codes and responses

Expected codes include `200`, `201`, `401`, `403`, `422` and `404`, depending on the operation. Laravel validation failures and controller responses are returned as JSON. Protected routes require a Sanctum bearer token.

Example login:

```http
POST /api/v1/auth/login
Content-Type: application/json

{
  "email": "client@example.com",
  "password": "password"
}
```

Example success response:

```json
{
  "token": "<sanctum-bearer-token>",
  "user": {
    "id": 1,
    "name": "Example User"
  }
}
```

Example protected request:

```http
GET /api/v1/me
Authorization: Bearer <sanctum-bearer-token>
Accept: application/json
```

`openapi.yaml` contains the endpoint-specific parameters and documented response descriptions.

## 4. API Security

- Laravel Sanctum bearer-token authentication protects private routes.
- A role middleware restricts administrator and role-specific actions.
- Passwords are securely hashed with Laravel's hashing/Bcrypt support.
- Request validation and database constraints reject malformed or duplicate data.
- Eloquent parameter binding and Laravel's query builder help protect against SQL injection.
- Environment variables keep database credentials and application secrets outside source control.
- `APP_KEY` is required for Laravel application/session/security operations.
- Production should use `APP_DEBUG=false` and HTTPS.
- Recommended additional production controls include HTTPS/HSTS where supported, rate limiting, secret rotation and database least-privilege credentials.

Do not commit `.env`, private keys or production credentials.

## 5. API Documentation

The complete Swagger/OpenAPI specification is [openapi.yaml](/D:/xampp/htdocs/trust_fix/openapi.yaml). It describes endpoint URLs, methods, parameters, bearer authentication, tags and selected responses. Run the application and open:

- Local Swagger UI: `http://127.0.0.1:8000/swagger`
- Local OpenAPI YAML: `http://127.0.0.1:8000/openapi.yaml`

For Swagger authorization, select **Authorize**, enter `Bearer <token>` or the configured bearer value required by the Swagger UI, and call a protected endpoint.

## Local Setup

### Requirements

- PHP 8.0 or newer
- Composer
- MySQL 5.7+ or MariaDB
- Laravel-supported extensions, including PDO MySQL, Mbstring and Zip

### Installation

```sh
git clone <repository-url>
cd trust_fix
composer install
cp .env.example .env
php artisan key:generate
```

Create the database named in `.env`, then configure:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=trust_fix_db
DB_USERNAME=<database-user>
DB_PASSWORD=<database-password>
```

Run migrations and optionally seed initial data:

```sh
php artisan migrate
php artisan db:seed
php artisan serve
```

Default local API base: `http://127.0.0.1:8000/api/v1`

## Database Seeders

Seeders are in [database/seeders](/D:/xampp/htdocs/trust_fix/database/seeders):

- `DatabaseSeeder.php`
- `AdminSeeder.php`
- `ServiceSectorSeeder.php`

Migrations contain the database queries/schema; the project does not rely on a standalone `.sql` file.

## Testing

Run the test suite:

```sh
php artisan test
```

The repository currently includes Laravel example unit/feature tests in [tests](/D:/xampp/htdocs/trust_fix/tests). The feature test checks the application's `/` response. For assessment-quality verification, extend tests to cover registration, login, authorization failures, role restrictions, validation, CRUD operations and database migrations. A database test configuration is required before adding database-dependent tests.

Manual API verification can be performed with Swagger, Postman or another HTTP client. Verify 200/201 success responses, 401 unauthenticated responses, 403 unauthorized-role responses and 422 validation responses.

## 7. API Deployment

The repository includes [Dockerfile](/D:/xampp/htdocs/trust_fix/Dockerfile), [docker-entrypoint.sh](/D:/xampp/htdocs/trust_fix/docker-entrypoint.sh) and [railway.toml](/D:/xampp/htdocs/trust_fix/railway.toml) for Railway deployment.

### Railway configuration

1. Create/add a MySQL database service and link it to `trust_fix`.
2. Generate `APP_KEY` with `php artisan key:generate --show`.
3. Set production variables on `trust_fix`, for example:

   ```dotenv
   APP_KEY=<generated Laravel key>
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://<railway-domain>
   DB_CONNECTION=mysql
   LOG_CHANNEL=stderr
   CACHE_DRIVER=file
   SESSION_DRIVER=file
   QUEUE_CONNECTION=sync
   ```

4. Either set `DATABASE_URL` or link/set the actual Railway database variables. The entrypoint supports `MYSQL*` Railway variables and Laravel `DB_*` variables.
5. Remove/avoid a pre-deploy migration command if it is not required; for startup migrations set `RUN_MIGRATIONS=true`, or run `php artisan migrate --force` once from Railway Shell.
6. Generate/provision the public Railway domain and set `APP_URL` to that HTTPS domain.
7. Redeploy and verify `/`, `/swagger`, `/openapi.yaml`, and representative API routes.

### Deployment evidence

- **Deployed API base URL:** `<add deployed Railway API base URL>`
- **Deployed Swagger URL:** `<add deployed Railway Swagger URL>`
- **Database:** Railway MySQL or linked production MySQL/MariaDB
- **Deployment status:** `<add successful/failed status and date>`
- **Operational check:** `<describe successful health/API request and response>`

The deployed URL and operational evidence should be added after Railway deployment is confirmed.

## 8. Project Presentation and Demonstration

Present and demonstrate:

1. The real-world problem and project objectives.
2. Intended users and functional requirements.
3. ERD and database relationships.
4. Laravel project structure and REST route design.
5. CRUD and state-change workflows.
6. Registration/login and bearer-token use.
7. Role-based authorization.
8. Validation and HTTP status-code behavior.
9. Swagger/OpenAPI endpoint documentation.
10. Deployed API and database operation.
11. Security mechanisms and environment-variable handling.

Suggested demonstration flow:

1. Register a client.
2. Log in and obtain a bearer token.
3. Register a technician and application.
4. Log in as/authorize the administrator and approve the technician.
5. Create/discover a sector and technician.
6. Create a service request as a client.
7. Submit a technician quotation.
8. Accept the quotation and demonstrate the resulting booking.
9. Update/cancel or complete a booking and submit a review.
10. Show Swagger and deployed API requests/responses.

## Repository Structure

```text
app/                 Application code
bootstrap/           Laravel bootstrap files
config/              Environment and service configuration
database/migrations  Database schema
database/seeders     Initial database data
public/              Web entry point
resources/           Views and frontend resources
routes/              Web and API routes
tests/               Unit and feature tests
openapi.yaml         Swagger/OpenAPI specification
Dockerfile           Railway container build
railway.toml         Railway deployment configuration
```
