// repository.js — ที่เก็บข้อมูลในหน่วยความจำ (ขั้น 4/6) เริ่มจาก data/seed.json ทุกครั้งที่สตาร์ต
import fs from 'node:fs';

export function createRepository() {
  const seed = JSON.parse(fs.readFileSync(new URL('../data/seed.json', import.meta.url), 'utf8'));
  const tasks = seed.tasks.map((t) => ({ ...t }));
  let nextId = Math.max(...tasks.map((t) => t.id)) + 1;
  return {
    findUser: (id) => seed.users.find((u) => u.id === id),
    userExists: (id) => seed.users.some((u) => u.id === id),
    projectExists: (id) => seed.projects.some((p) => p.id === id),
    listTasks: (status) => tasks.filter((t) => !status || t.status === status).sort((a, b) => a.id - b.id),
    findTask: (id) => tasks.find((t) => t.id === id) ?? null,
    titleTaken: (projectId, title, exceptId = null) => tasks.some((t) => t.project_id === projectId && t.title === title && t.id !== exceptId),
    insertTask(fields) {
      const now = new Date().toISOString();
      const t = { id: nextId++, ...fields, created_at: now, updated_at: now };
      tasks.push(t); return t;
    },
    updateTask: (task, fields) => Object.assign(task, fields, { updated_at: new Date().toISOString() }),
    removeTask: (task) => { tasks.splice(tasks.indexOf(task), 1); },
  };
}
