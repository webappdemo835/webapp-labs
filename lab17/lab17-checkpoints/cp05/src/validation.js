// validation.js — ตรวจข้อมูลที่ขอบระบบด้วย zod (ขั้น 7) : 415 → parser → 400 → (สิทธิ์ 403) → zod 422
import express from 'express';
import { z } from 'zod';
import { fail } from './problem.js';
import { trimTitle, codePointLength } from './title_rules.js';

const STATUSES = ['todo', 'doing', 'done'];

// ชุด middleware ต่อเส้นทาง (ห้าม app.use(express.json()) แบบ global เพราะจะตอบ 400/413 ก่อน 401/404)
export const jsonBody = [
  (req, res, next) => {
    const type = (req.get('content-type') ?? '').split(';')[0].trim().toLowerCase();
    return type === 'application/json' ? next() : next(fail(415, 'API นี้รับเนื้อหาแบบ application/json เท่านั้น'));
  },
  // body-parser ตีเนื้อหาว่าง (Content-Length: 0) เป็น {} จึงจดไว้ใน verify ว่าไม่มีไบต์เลย แล้วตอบ 400 เหมือน Laravel (ไม่ใช่ 422/200)
  express.json({ limit: '10kb', strict: true, verify: (req, res, buf) => { req.emptyBody = buf.length === 0; } }),
  (req, res, next) => ((req.body && typeof req.body === 'object' && !Array.isArray(req.body) && !req.emptyBody)
    ? next() : next(fail(400, 'เนื้อหาของคำขอต้องเป็น JSON object ที่ถูกรูปแบบ'))),
  // Laravel ทำกับสตริงทุกฟิลด์ก่อนตรวจ: ตัดช่องว่างสองปลาย (TrimStrings) แล้วเปลี่ยน "" เป็น null (ConvertEmptyStringsToNull)
  (req, res, next) => {
    for (const [k, v] of Object.entries(req.body)) if (typeof v === 'string') req.body[k] = trimTitle(v) || null;
    next();
  },
];

// zod ไม่ส่งผล flattenError ตรง ๆ: แปลงเป็น errors.<ฟิลด์> = [ข้อความ] ตามสัญญา
// unrecognized_keys มี path ว่าง ชื่อฟิลด์อยู่ใน i.keys (ทุกตัว เหมือน Laravel) ;
// Object.create(null) กันชื่อฟิลด์อย่าง constructor / __proto__ ที่ผู้เรียกส่งมา (อ็อบเจ็กต์ธรรมดามีคุณสมบัติสืบทอด)
export function toErrors(issues, text = (i) => i.message) {
  const errors = Object.create(null);
  for (const i of issues) {
    const keys = i.code === 'unrecognized_keys' ? i.keys : [i.path[0] ?? 'body'];
    for (const k of keys) (errors[k] ??= []).push(text(i, k));
  }
  return errors;
}
export const validate = (schema) => (req, res, next) => {
  const r = schema.safeParse(req.body);
  if (r.success) { req.valid = r.data; return next(); }
  next(fail(422, 'มีข้อมูลบางช่องไม่ถูกต้อง', { errors: toErrors(r.error.issues) }));
};

export function createSchemas(repo) {
  // trim ด้วยชุดอักขระที่ตรึงไว้ก่อน แล้วค่อยนับ code point 1..100 (ไม่ใช้ z.string().max(): นับหน่วย UTF-16 และทำก่อน trim)
  const title = z.string({ error: 'ชื่องานต้องเป็นข้อความ' })
    .transform(trimTitle)
    .pipe(z.string().min(1, { error: 'ชื่องานต้องไม่ว่าง' })
      .refine((s) => codePointLength(s) <= 100,
        { error: 'ชื่องานยาวเกิน 100 ตัวอักษร' }));
  // Laravel ยอมรับ "1" "+1" "-0" แต่ไม่ยอมรับ "01" (filter_var ของ PHP) จึงแปลงเฉพาะสตริงรูปแบบนี้
  const idLike = (schema) => z.preprocess((v) => (typeof v === 'string'
    && /^[+-]?(0|[1-9]\d*)$/.test(v) ? Number(v) : v), schema);
  const assignee = idLike(
    z.int({ error: 'ผู้รับผิดชอบที่เลือกไม่ถูกต้อง' })
      .refine((v) => repo.userExists(v),
        { error: 'ไม่พบผู้รับผิดชอบที่เลือก' }))
    .nullable().optional();
  const DATE_MSG = 'กำหนดส่งต้องเป็นวันที่ในรูปแบบ ปปปป-ดด-วว';
  const dueDate = z.string()
    .regex(/^\d{4}-\d{2}-\d{2}$/, { error: DATE_MSG })
    .refine((s) => {
      const d = new Date(`${s}T00:00:00Z`);
      return !isNaN(d) && d.toISOString().slice(0, 10) === s;
    }, { error: DATE_MSG })
    .refine((s) => +s.slice(0, 4) >= 2000 && +s.slice(0, 4) <= 2099,
      { error: 'กำหนดส่งต้องเป็นปี 2000–2099' })
    .nullable();
  const unknown = { error: 'มีฟิลด์ที่ไม่รู้จัก' };
  return {
    Create: z.strictObject({
      project_id: idLike(z.int({ error: 'โปรเจกต์ที่เลือกไม่ถูกต้อง' })
        .refine((v) => repo.projectExists(v),
          { error: 'ไม่พบโปรเจกต์ที่เลือก' })),
      title, assignee_id: assignee, due_date: dueDate.optional(),
    }, unknown),
    Patch: z.strictObject({
      title: title.optional(),
      status: z.enum(STATUSES,
        { error: 'สถานะต้องเป็น todo, doing หรือ done' }).optional(),
      assignee_id: assignee, due_date: dueDate.optional(),
    }, unknown),
  };
}

// query ของ GET /tasks: status, page >= 1, per_page 1–50 ; ตรวจสตริงเดิมก่อนแปลงเป็นตัวเลข (z.coerce.number รับ 1e1 และ 0x10)
// อ่านจาก URL ตามลำดับเหมือน PHP: คีย์ที่มาทีหลังทับคีย์ก่อนหน้า (page[]=1&page=2 ได้ 2, page=2&page[]=1 ได้อาร์เรย์ → 422)
// Laravel TrimStrings ตัดช่องว่างของค่า query ด้วย (status ใช้ trimTitle เหมือน page กับ per_page)
// เกิน 2^53-1 ถือว่าไม่ถูกต้อง (Laravel รับถึง 2^63-1 แต่ที่ปลายช่วงนั้น offset ล้นและตอบรายการผิด: ความต่างที่ตั้งใจ)
const digits = z.string().transform(trimTitle).pipe(z.string().regex(/^\+?[1-9]\d*$/))
  .transform(Number).pipe(z.number().max(Number.MAX_SAFE_INTEGER));
const Query = z.object({
  status: z.string().transform(trimTitle)
    .pipe(z.enum(STATUSES)).optional(),
  page: digits.optional(),
  per_page: digits.pipe(z.number().max(50)).optional(),
});
export function phpQuery(url) {
  const out = {};
  for (const [k, v] of new URLSearchParams(url.split('?')[1] ?? '')) {
    const key = k.replace(/^ +/, '');
    const m = /^(status|page|per_page)(\[[^\]]*\].*)?$/.exec(key);
    if (m) out[m[1]] = m[2] === undefined ? v : [v];
  }
  return out;
}
export function parseListQuery(url) {
  const q = Query.safeParse(phpQuery(url));
  if (q.success) return q.data;
  const text = (i, k) => (k === 'status' ? 'สถานะต้องเป็น todo, doing หรือ done' : `${k} ไม่ถูกต้อง`);
  throw fail(422, 'มีข้อมูลบางช่องไม่ถูกต้อง', { errors: toErrors(q.error.issues, text) });
}
