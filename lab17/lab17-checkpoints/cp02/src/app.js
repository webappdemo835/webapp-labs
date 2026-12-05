// app.js — cp02 (หลังขั้น 7): request-id/log → auth (401) → GET list, POST (415 → parser → 400 → zod 422), GET /:id (404) → errorHandler
import express from 'express';
import { requestLog, authenticate } from './auth.js';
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
  app.use('/api/v1', authenticate(tokens, repo.findUser));

  app.get('/api/v1/tasks', need('tasks:read'), c.list);
  app.post('/api/v1/tasks', ...jsonBody, need('tasks:write'), authorize('create'), validate(Create), c.create);
  app.get('/api/v1/tasks/:id', c.loadTask, need('tasks:read'), c.show);

  app.use(errorHandler);
  return app;
}
