// app.js — ประกอบแอป ลำดับการลงทะเบียน middleware สำคัญ (ลำดับตรวจเหมือน Laravel):
// cp03F: ขั้น 10 (policy) ยังไม่ทำ
//   cors → helmet → 405 → auth (401) → rate limit → ต่อเส้นทาง: 404 → 415 → parser → 400 → ability/Policy (403) → zod (422) → service (409)
import express from 'express';
import helmet from 'helmet';
import { cors } from './cors.js';
import { requestLog, authenticate } from './auth.js';
import { createRateLimiter } from './ratelimit.js';
import { methodGuard, notFound, testRoutes } from './handlers.js';
import { errorHandler } from './errors.js';
import { createRepository } from './repository.js';
import { createService } from './service.js';
import { createController } from './controller.js';
import { jsonBody, validate, createSchemas } from './validation.js';
import { need, authorize } from './policy.js';

export function createApp({ tokens, rateLimit = null, logRequests = false, exposeTestRoutes = false } = {}) {
  const repo = createRepository();
  const c = createController(createService(repo), repo);
  const { Create, Patch } = createSchemas(repo);
  const app = express();
  app.disable('x-powered-by');
  app.use(requestLog(logRequests));
  app.use(cors);
  // helmet ตั้งค่าให้ตรงสัญญา P1: frameguard deny, CSP frame-ancestors 'none' (useDefaults:false), referrer-policy; ไม่ใส่ HSTS/upgrade-insecure-requests เพราะห้องเรียนใช้ HTTP
  app.use(helmet({
    frameguard: { action: 'deny' }, referrerPolicy: { policy: 'strict-origin-when-cross-origin' }, hsts: false,
    contentSecurityPolicy: { useDefaults: false, directives: { defaultSrc: ["'none'"], frameAncestors: ["'none'"] } },
  }));
  methodGuard(app);
  app.use('/api/v1', authenticate(tokens, repo.findUser));
  if (rateLimit) app.use('/api/v1', createRateLimiter(rateLimit));

  app.get('/api/v1/tasks', need('tasks:read'), c.list);
  app.post('/api/v1/tasks', ...jsonBody, need('tasks:write'), authorize('create'), validate(Create), c.create);
  app.get('/api/v1/tasks/:id', c.loadTask, need('tasks:read'), c.show);
  app.patch('/api/v1/tasks/:id', c.loadTask, ...jsonBody, need('tasks:write'), authorize('update'), validate(Patch), c.update);
  app.delete('/api/v1/tasks/:id', c.loadTask, need('tasks:write'), authorize('delete'), c.remove);
  if (exposeTestRoutes) testRoutes(app);

  app.use(notFound);
  app.use(errorHandler);
  return app;
}
