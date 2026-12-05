// service.js — กติกาธุรกิจของงาน (ขั้น 6/9) คัดจาก TaskService ของ Laravel
import { fail } from './problem.js';

const DUPLICATE = 'มีงานชื่อนี้ในโปรเจกต์แล้ว';

export function createService(repo) {
  return {
    list: (status) => repo.listTasks(status),
    create(data) {
      // ชื่อซ้ำในโปรเจกต์เดียวกัน = 422 (ไม่ใช่ 409)
      if (repo.titleTaken(data.project_id, data.title)) throw fail(422, 'มีข้อมูลบางช่องไม่ถูกต้อง', { errors: { title: [DUPLICATE] } });
      return repo.insertTask({ project_id: data.project_id, title: data.title, status: 'todo', assignee_id: data.assignee_id ?? null, due_date: data.due_date ?? null });
    },
  };
}
