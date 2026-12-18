# TrustFix Node.js Backend

Express/Prisma implementation of the TrustFix API for PostgreSQL on Neon.

## Stack

- Node.js 20+
- Express
- Prisma ORM
- PostgreSQL/Neon
- JWT bearer authentication
- Zod validation
- Swagger UI

## Local setup

1. Copy `.env.example` to `.env`.
2. Set `DATABASE_URL` to the Neon PostgreSQL connection string.
3. Set a long random `JWT_SECRET`.
4. Install and initialize:

```sh
npm install
npx prisma generate
npx prisma db push
npm run dev
```

The API runs on `http://localhost:3000` by default.

- Health: `GET /health`
- API base: `/api/v1`
- Swagger: `GET /docs`
- OpenAPI YAML: `GET /openapi.yaml`

## Environment variables

| Variable | Required | Purpose |
| --- | --- | --- |
| `DATABASE_URL` | Yes | Neon PostgreSQL connection URL, including `sslmode=require` |
| `JWT_SECRET` | Yes | Secret used to sign bearer tokens |
| `PORT` | No | HTTP port (default `3000`) |
| `CORS_ORIGIN` | No | Allowed origin or `*` |
| `NODE_ENV` | No | Runtime environment |

Never commit `.env` or database passwords.

## Railway deployment

Set the root directory to `backend`, or deploy `backend` as a standalone service.

Configure:

- `DATABASE_URL`: Neon PostgreSQL connection string
- `JWT_SECRET`: long random value
- `PORT`: Railway supplies this automatically
- `CORS_ORIGIN`: frontend origin or `*`

The start command runs `prisma db push` and then starts Express. For production schema history, prefer a reviewed Prisma migration workflow instead of using `db push` for every deployment.

## Main routes

Authentication and profile:

- `POST /api/v1/auth/register-client`
- `POST /api/v1/auth/register-technician`
- `POST /api/v1/auth/login`
- `POST /api/v1/auth/logout`
- `GET /api/v1/me`
- `PATCH /api/v1/me`

Protected routes include administration, sectors, requests, quotations, bookings, notifications and technician availability. Public routes include:

- `GET /api/v1/technicians/:user`
- `GET /api/v1/technicians/:user/reviews`

Use `Authorization: Bearer <token>` for protected routes.

## Security

- Passwords are bcrypt hashed.
- Protected routes require JWT bearer authentication.
- Role middleware restricts administrator/role-specific operations.
- Helmet and CORS are enabled.
- Prisma parameterizes database queries.
- Production secrets belong in Railway environment variables, not Git.
