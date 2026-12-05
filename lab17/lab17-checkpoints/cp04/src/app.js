// app.js — cp04 (หลังขั้น 11): + 405 (Allow), 404 ของเส้นทางที่ไม่มี, เส้นทางทดสอบ 500 (EXPOSE_TEST_ROUTES=1)
import express from 'express';
import { requestLog, authenticate } from './auth.js';
import { errorHandler } from './errors.js';
import { createRepository } from './repository.js';
import { createService } from './service.js';
import { createController } from './controller.js';
import { jsonBody, validate, createSchemas } from './validation.js';
import { need, authorize } from './policy.js';
import { methodGuard, notFound, testRoutes } from './handlers.js';

export function createApp({ tokens, rateLimit = null, logRequests = false, exposeTestRoutes = false } = {}) {
  const repo = createRepository();
  const c = createController(createService(repo), repo);
  const { Create, Patch } = createSchemas(repo);
  const app = express();
  app.disable('x-powered-by');
  app.use(requestLog(logRequests));
  methodGuard(app);
  app.use('/api/v1', authenticate(tokens, repo.findUser));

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
