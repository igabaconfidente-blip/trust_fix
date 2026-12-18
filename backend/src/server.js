import 'dotenv/config';
import express from 'express';
import cors from 'cors';
import helmet from 'helmet';
import bcrypt from 'bcryptjs';
import jwt from 'jsonwebtoken';
import { PrismaClient } from '@prisma/client';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { z } from 'zod';

const prisma = new PrismaClient();
const app = express();
const port = process.env.PORT || 3000;
const jwtSecret = process.env.JWT_SECRET;

app.use(helmet({ crossOriginResourcePolicy: false, contentSecurityPolicy: false }));
app.use(cors({ origin: process.env.CORS_ORIGIN || '*', credentials: process.env.CORS_ORIGIN !== '*' }));
app.use(express.json({ limit: '1mb' }));

const asyncRoute = (handler) => (req, res, next) => Promise.resolve(handler(req, res, next)).catch(next);
const schemas = {
  register: z.object({
    name: z.string().min(1).max(255),
    email: z.string().email().max(255),
    phone: z.string().max(30).optional().nullable(),
    password: z.string().min(8),
  }),
};

function signToken(user) {
  return jwt.sign({ sub: String(user.id), role: user.role }, jwtSecret, { expiresIn: '7d' });
}

async function authenticate(req, res, next) {
  const header = req.headers.authorization;
  if (!header?.startsWith('Bearer ')) return res.status(401).json({ message: 'Unauthenticated.', code: 'UNAUTHENTICATED' });
  try {
    const payload = jwt.verify(header.slice(7), jwtSecret);
    const user = await prisma.user.findUnique({ where: { id: Number(payload.sub) } });
    if (!user || user.accountStatus !== 'ACTIVE') return res.status(401).json({ message: 'Invalid or inactive account.', code: 'UNAUTHENTICATED' });
    req.user = user;
    next();
  } catch {
    return res.status(401).json({ message: 'Invalid token.', code: 'UNAUTHENTICATED' });
  }
}

const role = (...roles) => (req, res, next) =>
  roles.includes(req.user.role) ? next() : res.status(403).json({ message: 'Forbidden.', code: 'FORBIDDEN' });

function validate(schema) {
  return (req, res, next) => {
    const result = schema.safeParse(req.body);
    if (!result.success) return res.status(422).json({ message: 'Validation failed.', code: 'VALIDATION_FAILED', errors: result.error.flatten() });
    req.validated = result.data;
    next();
  };
}

function id(req, name = 'id') {
  const value = Number(req.params[name]);
  if (!Number.isInteger(value) || value < 1) throw Object.assign(new Error('Invalid identifier.'), { status: 409 });
  return value;
}

const technicianProfileInclude = {
  user: { select: { id: true, name: true, email: true, phone: true, role: true, accountStatus: true } },
  services: { include: { sector: true } },
};

app.get('/health', (_req, res) => res.json({ status: 'ok' }));
app.get(['/','/status'], (req, res) => {
  const status = {
    status: 'working',
    service: 'TrustFix Backend',
    message: '=== BACKEND WORK===',
    environment: process.env.NODE_ENV || 'development',
  };
  if (req.accepts(['html', 'json']) === 'html') {
    return res.type('html').send(`<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>TrustFix Backend</title></head><body style="font-family:Arial,sans-serif;padding:2rem"><h1>=== BACKEND WORK===</h1><p><strong>TrustFix Backend</strong> is working.</p><p><a href="/docs">Open Swagger documentation</a></p><p><a href="/health">Health check</a></p></body></html>`);
  }
  return res.json(status);
});

const __dirname = path.dirname(fileURLToPath(import.meta.url));
try {
  const specPath = [path.resolve(__dirname, '../openapi.yaml'), path.resolve(__dirname, '../api/openapi.yaml')]
    .find(candidate => fs.existsSync(candidate));
  if (!specPath) throw new Error('OpenAPI specification not found.');
  app.get(['/docs', '/docs/'], (_req, res) => res.type('html').send(`<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TrustFix API Documentation</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5/swagger-ui.css">
  <style>html{box-sizing:border-box}*,*:before,*:after{box-sizing:inherit}body{margin:0;background:#fff}.topbar{display:none}</style>
</head>
<body>
  <div id="swagger-ui"></div>
  <script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5/swagger-ui-standalone-preset.js"></script>
  <script>
    window.onload = () => {
      window.ui = SwaggerUIBundle({
        url: '/openapi.yaml',
        dom_id: '#swagger-ui',
        deepLinking: true,
        presets: [SwaggerUIBundle.presets.apis, SwaggerUIStandalonePreset],
        plugins: [SwaggerUIBundle.plugins.DownloadUrl],
        layout: 'StandaloneLayout'
      });
    };
  </script>
</body>
</html>`));
  app.get('/openapi.yaml', (_req, res) => res.type('application/yaml').send(fs.readFileSync(specPath, 'utf8')));
} catch {
  app.get('/openapi.yaml', (_req, res) => res.status(404).json({ message: 'OpenAPI specification not found.' }));
}

app.post('/api/v1/auth/register-client', validate(schemas.register), asyncRoute(async (req, res) => {
  const data = req.validated;
  if (await prisma.user.findUnique({ where: { email: data.email } })) return res.status(409).json({ message: 'Email already exists.', code: 'CONFLICT' });
  const user = await prisma.user.create({ data: { ...data, password: await bcrypt.hash(data.password, 12), role: 'CLIENT', accountStatus: 'ACTIVE' } });
  const { password, ...safe } = user;
  res.status(201).json({ message: 'Client registered.', user: safe });
}));

const technicianRegisterSchema = schemas.register.extend({
  biography: z.string().optional().nullable(),
  experience_years: z.number().int().min(0).optional(),
  service_area: z.string().max(255).optional().nullable(),
  sector_ids: z.array(z.number().int()).optional(),
});
app.post('/api/v1/auth/register-technician', validate(technicianRegisterSchema), asyncRoute(async (req, res) => {
  const data = req.validated;
  if (await prisma.user.findUnique({ where: { email: data.email } })) return res.status(409).json({ message: 'Email already exists.', code: 'CONFLICT' });
  const user = await prisma.user.create({
    data: {
      name: data.name,
      email: data.email,
      phone: data.phone,
      password: await bcrypt.hash(data.password, 12),
      role: 'TECHNICIAN',
      accountStatus: 'ACTIVE',
      technicianProfile: {
        create: {
          biography: data.biography,
          experienceYears: data.experience_years ?? 0,
          serviceArea: data.service_area,
          applicationStatus: 'PENDING',
          submittedAt: new Date(),
        },
      },
    },
    include: { technicianProfile: true },
  });
  if (data.sector_ids?.length) {
    await prisma.technicianService.createMany({ data: data.sector_ids.map(sectorId => ({ technicianId: user.technicianProfile.id, sectorId, isActive: true })), skipDuplicates: true });
  }
  res.status(201).json({ message: 'Technician application submitted and awaiting review.', application_status: 'PENDING' });
}));

app.post('/api/v1/auth/login', validate(z.object({ email: z.string().email(), password: z.string().min(1) })), asyncRoute(async (req, res) => {
  const user = await prisma.user.findUnique({ where: { email: req.validated.email } });
  if (!user || !(await bcrypt.compare(req.validated.password, user.password)) || user.accountStatus !== 'ACTIVE') {
    return res.status(401).json({ message: 'Invalid credentials or inactive account.', code: 'UNAUTHORIZED' });
  }
  const { password, ...safe } = user;
  res.json({ token: signToken(user), user: safe });
}));

app.get('/api/v1/technicians/:user/reviews', asyncRoute(async (req, res) => res.json({ data: await prisma.review.findMany({ where: { technicianId: id(req, 'user') } }) })));
app.get('/api/v1/technicians/:user', asyncRoute(async (req, res) => res.json({ technician: await prisma.user.findUnique({ where: { id: id(req, 'user') }, include: { technicianProfile: true } }) })));
app.get('/api/v1/technicians/:user/availability', asyncRoute(async (req, res) => {
  const profile = await prisma.technicianProfile.findUnique({ where: { userId: id(req, 'user') } });
  if (!profile) return res.status(404).json({ message: 'Technician not found.', code: 'NOT_FOUND' });
  res.json({ data: await prisma.technicianAvailability.findMany({ where: { technicianId: profile.id } }) });
}));

app.use('/api/v1', authenticate);

app.post('/api/v1/auth/logout', (_req, res) => res.json({ message: 'Logged out.' }));
app.get('/api/v1/me', asyncRoute(async (req, res) => res.json({ user: await prisma.user.findUnique({ where: { id: req.user.id }, include: { technicianProfile: true } }) })));
app.patch('/api/v1/me', asyncRoute(async (req, res) => {
  const body = z.object({ name: z.string().min(1).max(255).optional(), phone: z.string().max(30).optional().nullable() }).parse(req.body);
  const user = await prisma.user.update({ where: { id: req.user.id }, data: body, include: { technicianProfile: true } });
  res.json({ user });
}));

app.get('/api/v1/admin/technician-applications', role('ADMIN'), asyncRoute(async (req, res) => {
  const status = req.query.status;
  const applications = await prisma.technicianProfile.findMany({ where: status ? { applicationStatus: status } : {}, include: technicianProfileInclude, orderBy: { createdAt: 'desc' } });
  res.json({ data: applications });
}));
app.get('/api/v1/admin/technician-applications/:application', role('ADMIN'), asyncRoute(async (req, res) => res.json({ application: await prisma.technicianProfile.findUnique({ where: { id: id(req, 'application') }, include: technicianProfileInclude }) })));

async function decideApplication(req, res, status) {
  if (status === 'REJECTED' && !req.body.decision_note?.trim()) return res.status(422).json({ message: 'Decision note is required.', code: 'VALIDATION_FAILED' });
  const applicationId = id(req, 'application');
  const application = await prisma.technicianProfile.update({ where: { id: applicationId }, data: {
    applicationStatus: status, reviewedById: req.user.id, reviewedAt: new Date(), decisionNote: req.body.decision_note ?? null,
  } });
  await prisma.auditLog.create({ data: { actorUserId: req.user.id, action: `technician_application_${status}`, targetType: 'TechnicianProfile', targetId: applicationId, ipAddress: req.ip, userAgent: String(req.get('user-agent') || '').slice(0, 1000) } });
  res.json({ message: `Application ${status}.`, application });
}
app.patch('/api/v1/admin/technician-applications/:application/approve', role('ADMIN'), asyncRoute((req, res) => decideApplication(req, res, 'APPROVED')));
app.patch('/api/v1/admin/technician-applications/:application/reject', role('ADMIN'), asyncRoute((req, res) => decideApplication(req, res, 'REJECTED')));
app.get('/api/v1/admin/users', role('ADMIN'), asyncRoute(async (req, res) => {
  const search = req.query.search?.trim();
  const users = await prisma.user.findMany({
    where: {
      ...(req.query.role ? { role: req.query.role } : {}),
      ...(req.query.account_status ? { accountStatus: req.query.account_status } : {}),
      ...(search ? { OR: [{ name: { contains: search, mode: 'insensitive' } }, { email: { contains: search, mode: 'insensitive' } }, { phone: { contains: search, mode: 'insensitive' } }] } : {}),
    }, orderBy: { createdAt: 'desc' },
  });
  res.json({ data: users });
}));
app.patch('/api/v1/admin/users/:user/status', role('ADMIN'), asyncRoute(async (req, res) => {
  const user = await prisma.user.update({ where: { id: id(req, 'user') }, data: { accountStatus: req.body.account_status } });
  res.json({ message: 'Account status updated.', user });
}));

app.post('/api/v1/admin/sectors', role('ADMIN'), asyncRoute(async (req, res) => {
  const sector = await prisma.serviceSector.create({ data: { name: req.body.name, description: req.body.description ?? null, isActive: req.body.is_active ?? true } });
  res.status(201).json({ sector });
}));
app.put('/api/v1/admin/sectors/:sector', role('ADMIN'), asyncRoute(async (req, res) => res.json({ sector: await prisma.serviceSector.update({ where: { id: id(req, 'sector') }, data: { name: req.body.name, description: req.body.description, isActive: req.body.is_active } }) })));
app.delete('/api/v1/admin/sectors/:sector', role('ADMIN'), asyncRoute(async (req, res) => {
  await prisma.serviceSector.delete({ where: { id: id(req, 'sector') } });
  res.status(204).send();
}));

app.get('/api/v1/sectors', asyncRoute(async (_req, res) => res.json({ data: await prisma.serviceSector.findMany({ where: { isActive: true } }) })));
app.get('/api/v1/sectors/:sector', asyncRoute(async (req, res) => res.json({ sector: await prisma.serviceSector.findUnique({ where: { id: id(req, 'sector') } }) })));
app.get('/api/v1/sectors/:sector/technicians', asyncRoute(async (req, res) => {
  const services = await prisma.technicianService.findMany({ where: { sectorId: id(req, 'sector'), isActive: true, technician: { applicationStatus: 'APPROVED', user: { accountStatus: 'ACTIVE' } } }, include: { technician: { include: { user: true } } } });
  res.json({ data: services });
}));

app.get('/api/v1/technician/availability', role('TECHNICIAN'), asyncRoute(async (req, res) => {
  const profile = await prisma.technicianProfile.findUnique({ where: { userId: req.user.id } });
  res.json({ data: await prisma.technicianAvailability.findMany({ where: { technicianId: profile.id } }) });
}));
app.post('/api/v1/technician/availability', role('TECHNICIAN'), asyncRoute(async (req, res) => {
  const profile = await prisma.technicianProfile.findUnique({ where: { userId: req.user.id } });
  const data = await prisma.technicianAvailability.create({ data: { technicianId: profile.id, dayOfWeek: req.body.day_of_week, startTime: req.body.start_time, endTime: req.body.end_time, isAvailable: req.body.is_available ?? true } });
  res.status(201).json({ availability: data });
}));
app.post('/api/v1/technician/availability-blocks', role('TECHNICIAN'), asyncRoute(async (req, res) => {
  const profile = await prisma.technicianProfile.findUnique({ where: { userId: req.user.id } });
  const data = await prisma.availabilityBlock.create({ data: { technicianId: profile.id, startAt: new Date(req.body.start_at), endAt: new Date(req.body.end_at), reason: req.body.reason } });
  res.status(201).json({ block: data });
}));

app.post('/api/v1/service-requests', role('CLIENT'), asyncRoute(async (req, res) => {
  const data = z.object({ technician_id: z.number().int(), sector_id: z.number().int(), problem_description: z.string().min(1), service_address: z.string().min(1).max(255), requested_start: z.string().datetime({ offset: true }), requested_end: z.string().datetime({ offset: true }) }).parse(req.body);
  const technician = await prisma.user.findUnique({ where: { id: data.technician_id }, include: { technicianProfile: true } });
  if (!technician || technician.role !== 'TECHNICIAN' || technician.accountStatus !== 'ACTIVE' || technician.technicianProfile?.applicationStatus !== 'APPROVED') return res.status(409).json({ message: 'Technician is not available.', code: 'TECHNICIAN_UNAVAILABLE' });
  const serviceRequest = await prisma.serviceRequest.create({ data: { clientId: req.user.id, technicianId: technician.id, sectorId: data.sector_id, problemDescription: data.problem_description, serviceAddress: data.service_address, requestedStart: new Date(data.requested_start), requestedEnd: new Date(data.requested_end), status: 'REQUESTED' } });
  await prisma.notification.create({ data: { userId: technician.id, title: 'New service request', message: 'You have received a new service request.' } });
  res.status(201).json({ request: serviceRequest });
}));
app.get('/api/v1/service-requests', asyncRoute(async (req, res) => {
  const where = req.user.role === 'CLIENT' ? { clientId: req.user.id } : req.user.role === 'TECHNICIAN' ? { technicianId: req.user.id } : {};
  res.json({ data: await prisma.serviceRequest.findMany({ where, orderBy: { createdAt: 'desc' } }) });
}));
app.patch('/api/v1/service-requests/:serviceRequest/accept', role('TECHNICIAN'), asyncRoute(async (req, res) => {
  const serviceRequest = await prisma.serviceRequest.findUnique({ where: { id: id(req, 'serviceRequest') } });
  if (!serviceRequest || serviceRequest.technicianId !== req.user.id) return res.status(403).json({ message: 'Forbidden.', code: 'FORBIDDEN' });
  const updated = await prisma.serviceRequest.update({ where: { id: serviceRequest.id }, data: { status: 'ACCEPTED' } });
  res.json({ request: updated });
}));
app.patch('/api/v1/service-requests/:serviceRequest/decline', role('TECHNICIAN'), asyncRoute(async (req, res) => {
  const serviceRequest = await prisma.serviceRequest.findUnique({ where: { id: id(req, 'serviceRequest') } });
  if (!serviceRequest || serviceRequest.technicianId !== req.user.id) return res.status(403).json({ message: 'Forbidden.', code: 'FORBIDDEN' });
  res.json({ request: await prisma.serviceRequest.update({ where: { id: serviceRequest.id }, data: { status: 'DECLINED' } }) });
}));
app.post('/api/v1/service-requests/:serviceRequest/quotation', role('TECHNICIAN'), asyncRoute(async (req, res) => {
  const requestId = id(req, 'serviceRequest');
  const serviceRequest = await prisma.serviceRequest.findUnique({ where: { id: requestId } });
  if (!serviceRequest || serviceRequest.technicianId !== req.user.id) return res.status(403).json({ message: 'Forbidden.', code: 'FORBIDDEN' });
  if (serviceRequest.status !== 'ACCEPTED') return res.status(409).json({ message: 'Request must be accepted before quoting.', code: 'INVALID_STATE' });
  const quotation = await prisma.quotation.create({ data: { requestId, technicianId: req.user.id, amount: req.body.amount, currency: String(req.body.currency || 'RWF').toUpperCase(), explanation: req.body.explanation, status: 'PENDING', submittedAt: new Date() } });
  await prisma.serviceRequest.update({ where: { id: requestId }, data: { status: 'QUOTED' } });
  res.status(201).json({ quotation });
}));

app.post('/api/v1/quotations/:quotation/accept', role('CLIENT'), asyncRoute(async (req, res) => {
  const quotation = await prisma.quotation.findUnique({ where: { id: id(req, 'quotation') }, include: { request: true } });
  if (!quotation || quotation.request.clientId !== req.user.id) return res.status(403).json({ message: 'Forbidden.', code: 'FORBIDDEN' });
  const booking = await prisma.$transaction(async tx => {
    const updated = await tx.quotation.update({ where: { id: quotation.id }, data: { status: 'ACCEPTED', clientDecidedAt: new Date() } });
    await tx.serviceRequest.update({ where: { id: quotation.requestId }, data: { status: 'QUOTED' } });
    return tx.booking.create({ data: { requestId: quotation.requestId, clientId: quotation.request.clientId, technicianId: quotation.request.technicianId, startAt: quotation.request.requestedStart, endAt: quotation.request.requestedEnd, agreedAmount: updated.amount, currency: updated.currency, status: 'CONFIRMED', confirmedAt: new Date() } });
  });
  res.status(201).json({ booking });
}));
app.post('/api/v1/quotations/:quotation/decline', role('CLIENT'), asyncRoute(async (req, res) => {
  const quotation = await prisma.quotation.findUnique({ where: { id: id(req, 'quotation') }, include: { request: true } });
  if (!quotation || quotation.request.clientId !== req.user.id) return res.status(403).json({ message: 'Forbidden.', code: 'FORBIDDEN' });
  await prisma.quotation.update({ where: { id: quotation.id }, data: { status: 'DECLINED', clientDecidedAt: new Date() } });
  await prisma.serviceRequest.update({ where: { id: quotation.requestId }, data: { status: 'DECLINED' } });
  res.json({ message: 'Quotation declined.', quotation });
}));

app.get('/api/v1/bookings', asyncRoute(async (req, res) => {
  const where = req.user.role === 'CLIENT' ? { clientId: req.user.id } : req.user.role === 'TECHNICIAN' ? { technicianId: req.user.id } : {};
  res.json({ data: await prisma.booking.findMany({ where, orderBy: { createdAt: 'desc' } }) });
}));
app.patch('/api/v1/bookings/:booking/status', role('TECHNICIAN'), asyncRoute(async (req, res) => {
  const booking = await prisma.booking.findUnique({ where: { id: id(req, 'booking') } });
  if (!booking || booking.technicianId !== req.user.id) return res.status(403).json({ message: 'Forbidden.', code: 'FORBIDDEN' });
  const allowed = (booking.status === 'CONFIRMED' && req.body.status === 'IN_PROGRESS') || (booking.status === 'IN_PROGRESS' && req.body.status === 'COMPLETED');
  if (!allowed) return res.status(409).json({ message: 'Invalid booking status transition.', code: 'INVALID_STATE' });
  res.json({ booking: await prisma.booking.update({ where: { id: booking.id }, data: { status: req.body.status, ...(req.body.status === 'COMPLETED' ? { completedAt: new Date() } : {}) } }) });
}));
app.post('/api/v1/bookings/:booking/cancel', asyncRoute(async (req, res) => {
  const booking = await prisma.booking.findUnique({ where: { id: id(req, 'booking') } });
  if (!booking || (req.user.role !== 'ADMIN' && booking.clientId !== req.user.id && booking.technicianId !== req.user.id)) return res.status(403).json({ message: 'Forbidden.', code: 'FORBIDDEN' });
  if (!req.body.reason) return res.status(422).json({ message: 'Validation failed.', code: 'VALIDATION_FAILED' });
  res.json({ booking: await prisma.booking.update({ where: { id: booking.id }, data: { status: 'CANCELLED', cancelledAt: new Date(), cancelledById: req.user.id, cancellationReason: req.body.reason } }) });
}));
app.post('/api/v1/bookings/:booking/review', role('CLIENT'), asyncRoute(async (req, res) => {
  const booking = await prisma.booking.findUnique({ where: { id: id(req, 'booking') }, include: { review: true } });
  if (!booking || booking.clientId !== req.user.id) return res.status(403).json({ message: 'Forbidden.', code: 'FORBIDDEN' });
  if (booking.status !== 'COMPLETED') return res.status(422).json({ message: 'Booking is not completed.', code: 'INVALID_STATE' });
  if (booking.review) return res.status(409).json({ message: 'Booking already reviewed.', code: 'DUPLICATE_REVIEW' });
  const review = await prisma.review.create({ data: { bookingId: booking.id, clientId: req.user.id, technicianId: booking.technicianId, rating: req.body.rating, message: req.body.message } });
  res.status(201).json({ review });
}));
app.get('/api/v1/notifications', asyncRoute(async (req, res) => res.json({ data: await prisma.notification.findMany({ where: { userId: req.user.id }, orderBy: { createdAt: 'desc' } }) })));
app.patch('/api/v1/notifications/:notification/read', asyncRoute(async (req, res) => {
  const notification = await prisma.notification.findUnique({ where: { id: id(req, 'notification') } });
  if (!notification || notification.userId !== req.user.id) return res.status(403).json({ message: 'Forbidden.', code: 'FORBIDDEN' });
  res.json({ notification: await prisma.notification.update({ where: { id: notification.id }, data: { readAt: new Date() } }) });
}));

app.use((error, _req, res, _next) => {
  if (error instanceof z.ZodError) return res.status(422).json({ message: 'Validation failed.', code: 'VALIDATION_FAILED', errors: error.flatten() });
  if (error.code === 'P2002') return res.status(409).json({ message: 'A record with this value already exists.', code: 'CONFLICT' });
  if (error.code === 'P2025') return res.status(404).json({ message: 'Record not found.', code: 'NOT_FOUND' });
  console.error(error);
  res.status(error.status || 500).json({ message: error.status ? error.message : 'Internal server error.', code: error.code || 'INTERNAL_ERROR' });
});

if (!jwtSecret && process.env.VERCEL !== '1') {
  console.error('JWT_SECRET is required.');
  process.exit(1);
}

if (process.env.VERCEL !== '1') {
  app.listen(port, '0.0.0.0', () => console.log(`TrustFix API listening on port ${port}`));
}

export default app;
