// policy.js — ขั้น 10 ยังไม่ทำ: ตอนนี้อนุญาตทุกอย่าง (ผู้ใช้ทุกคนและ token ทุกชนิดผ่านหมด)
// ขั้น 10 จะแทนไฟล์นี้ด้วยสิทธิ์จริง: ability ของ token (tasks:read / tasks:write) + Policy ของ admin / member / guest
export const need = () => (req, res, next) => next();
export const authorize = () => (req, res, next) => next();
