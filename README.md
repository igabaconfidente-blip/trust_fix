# TrustFix

TrustFix is a full-stack service marketplace for technician applications, service requests, quotations, bookings and reviews.

## Repository layout

- `backend/` - Node.js, Express, Prisma and PostgreSQL/Neon API
- `frontend/` - React, Vite and Tailwind CSS web application

## Technology

| Layer | Technology |
| --- | --- |
| Backend | Node.js and Express |
| ORM | Prisma |
| Database | PostgreSQL hosted on Neon |
| Authentication | JWT bearer tokens |
| API documentation | Swagger UI |
| Frontend | React and Vite |
| Styling | Tailwind CSS |

## Local setup

### Backend

```sh
cd backend
npm install
npx prisma generate
npx prisma db push
npm run dev
```

Backend URL: `http://localhost:3000`

### Frontend

```sh
cd frontend
npm install
npm run dev
```

Create `frontend/.env` from `frontend/.env.example`:

```dotenv
VITE_API_URL=http://localhost:3000/api/v1
```

## Environment variables

### Backend `backend/.env`

```dotenv
DATABASE_URL="postgresql://<role>:<password>@<neon-host>/<database>?sslmode=require"
JWT_SECRET="<long-random-secret>"
PORT=3000
NODE_ENV=development
CORS_ORIGIN="*"
```

Configured Neon project details:

- Host: `ep-soft-cherry-bg1ol52n-pooler.c-9.eu-central-1.aws.neon.tech`
- Database: `neondb`
- Role: `neondb_owner`
- Password: stored locally in `backend/.env`
- Required parameter: `sslmode=require`

The live database password and `JWT_SECRET` are secrets. Rotate credentials previously shared in chat or exposed in screenshots/logs. Do not add live credentials to Git or documentation.

Generate a JWT secret:

```sh
node -e "console.log(require('crypto').randomBytes(48).toString('base64url'))"
```

### Frontend `frontend/.env`

| Variable | Required | Description |
| --- | --- | --- |
| `VITE_API_URL` | Yes | Express API base, including `/api/v1` |

Local:

```dotenv
VITE_API_URL=http://localhost:3000/api/v1
```

Production:

```dotenv
VITE_API_URL=https://<backend-domain>/api/v1
```

Set backend `CORS_ORIGIN=*` for unrestricted access, or set it to the exact deployed frontend origin such as `https://frontend.example.com`.

## API routes

- Health: `GET /health`
- Backend status: `GET /`
- Swagger: `GET /docs`
- OpenAPI: `GET /openapi.yaml`
- API base: `/api/v1`

Protected routes use `Authorization: Bearer <jwt>`.

## Vercel deployment

Deploy `backend/` as one Vercel project.

1. Set the project Root Directory to `backend`.
2. Add `DATABASE_URL`, `JWT_SECRET`, `CORS_ORIGIN`, and `NODE_ENV` in Vercel Project Settings > Environment Variables.
3. Set `DATABASE_URL` to the Neon pooled connection string with `sslmode=require`.
4. Deploy.
5. Verify `/`, `/health`, `/docs`, and `/openapi.yaml`.

Example production values:

```dotenv
DATABASE_URL="postgresql://<role>:<password>@<neon-host>/<database>?sslmode=require"
JWT_SECRET="<production-long-random-secret>"
CORS_ORIGIN="*"
NODE_ENV="production"
```

Deploy `frontend/` as a separate Vercel project:

```dotenv
VITE_API_URL="https://<backend-domain>/api/v1"
```

Set frontend Root Directory to `frontend`.

## Swagger

Swagger is served from `/docs` using Swagger UI assets from jsDelivr. This avoids Vercel MIME failures caused by local Swagger asset routes being rewritten to the serverless function. The specification is served from `/openapi.yaml`.

## Security

- Never commit `backend/.env`.
- Rotate credentials previously shared in public channels or chat.
- Use separate development and production JWT secrets.
- Restrict `CORS_ORIGIN` to the frontend domain in production where practical.
- Use a least-privilege Neon role.
- Use `npx prisma db push` for development or a reviewed migration workflow for production.

## Build verification

Backend:

```sh
cd backend
npx prisma validate
npm start
```

Frontend:

```sh
cd frontend
npm install
npm run build
```
