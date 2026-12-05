// policy.js — สิทธิ์ของผู้ใช้ (Policy) และ ability ของ token (ขั้น 10)
// admin ทำได้ทุกอย่าง; member สร้างได้ แก้เฉพาะงานที่ตนรับผิดชอบ; DELETE เฉพาะ admin; guest อ่านอย่างเดียว
import { fail } from './problem.js';

const DENIED = 'บัญชีนี้ไม่มีสิทธิ์ทำรายการนี้';
export const can = {
  create: (u) => ['admin', 'member'].includes(u.role),
  update: (u, t) => u.role === 'admin' || (u.role === 'member' && t.assignee_id === u.id),
  delete: (u) => u.role === 'admin',
};
// ability ของ token: tasks:read / tasks:write
export const need = (ability) => (req, res, next) => (req.abilities.includes(ability) ? next() : next(fail(403, DENIED)));
// Policy: action = create | update | delete
export const authorize = (action) => (req, res, next) => (can[action](req.user, req.task) ? next() : next(fail(403, DENIED)));
