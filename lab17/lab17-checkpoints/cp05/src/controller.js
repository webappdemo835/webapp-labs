// controller.js — รับ req ส่ง res ; เรียก service ; ไม่มีกติกาธุรกิจ (ขั้น 6)
import { fail } from './problem.js';
import { parseListQuery } from './validation.js';

export function createController(service, repo) {
  return {
    // 404: id ต้องเป็นจำนวนเต็มบวกที่มีจริง ; detail เฉพาะ id จำนวนเต็มบวกที่ไม่เจอ
    loadTask(req, res, next) {
      const t = /^\d+$/.test(req.params.id) ? repo.findTask(Number(req.params.id)) : null;
      if (!t) return next(fail(404, /^[1-9]\d*$/.test(req.params.id) ? `ไม่พบงานหมายเลข ${req.params.id}` : null));
      req.task = t; next();
    },
    list(req, res, next) {
      try {
        const { status, page = 1, per_page = 10 } = parseListQuery(req.originalUrl);
        const rows = service.list(status);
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
      } catch (e) { next(e); }
    },
    show: (req, res) => res.json({ data: req.task }),
    create(req, res, next) {
      try {
        const t = service.create(req.valid);
        res.status(201).set('Location', `${req.protocol}://${req.get('host')}/api/v1/tasks/${t.id}`).json({ data: t });
      } catch (e) { next(e); }
    },
    update(req, res, next) {
      try { res.json({ data: service.update(req.task, req.valid) }); } catch (e) { next(e); }
    },
    remove(req, res) { service.remove(req.task); res.status(204).end(); },
  };
}
