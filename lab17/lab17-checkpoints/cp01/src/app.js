// app.js — cp01 (หลังขั้น 4): Express ตัวแรก GET /api/v1/tasks คืน { data, links, meta } จาก repository.js (ยังไม่มี auth / validation)
import express from 'express';
import { createRepository } from './repository.js';

export function createApp() {
  const repo = createRepository();
  const app = express();
  app.disable('x-powered-by');
  app.get('/api/v1/tasks', (req, res) => {
    const status = ['todo', 'doing', 'done'].includes(req.query.status) ? req.query.status : undefined;
    const page = Math.max(1, Number.parseInt(req.query.page ?? '1', 10) || 1);
    const per_page = Math.min(50, Math.max(1, Number.parseInt(req.query.per_page ?? '10', 10) || 10));
    const rows = repo.listTasks(status);
    const last = Math.max(1, Math.ceil(rows.length / per_page));
    const slice = rows.slice((page - 1) * per_page, page * per_page);
    const base = `${req.protocol}://${req.get('host')}/api/v1/tasks`;
    const url = (p) => `${base}?${new URLSearchParams({ ...(status ? { status } : {}), ...(req.query.per_page ? { per_page } : {}), page: p })}`;
    res.json({
      data: slice,
      links: { first: url(1), last: url(last), prev: page > 1 ? url(page - 1) : null, next: page < last ? url(page + 1) : null },
      meta: { current_page: page, from: slice.length ? (page - 1) * per_page + 1 : null, last_page: last, per_page,
        to: slice.length ? Math.min(page * per_page, rows.length) : null, total: rows.length },
    });
  });
  return app;
}
