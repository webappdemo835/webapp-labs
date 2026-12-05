// service.js — กติกาธุรกิจของงาน (ขั้น 6/9) คัดจาก TaskService ของ Laravel
import { fail } from './problem.js';

const NEXT_STATUS = { todo: 'doing', doing: 'done' };
const DUPLICATE = 'มีงานชื่อนี้ในโปรเจกต์แล้ว';

export function createService(repo) {
  return {
    list: (status) => repo.listTasks(status),
    create(data) {
      // ชื่อซ้ำในโปรเจกต์เดียวกัน = 422 (ไม่ใช่ 409)
      if (repo.titleTaken(data.project_id, data.title)) throw fail(422, 'มีข้อมูลบางช่องไม่ถูกต้อง', { errors: { title: [DUPLICATE] } });
      return repo.insertTask({ project_id: data.project_id, title: data.title, status: 'todo', assignee_id: data.assignee_id ?? null, due_date: data.due_date ?? null });
    },
    update(task, data) {
      // ตรวจทุกกฎก่อนบันทึก: ถ้าถูกปฏิเสธ ต้องไม่เปลี่ยนฟิลด์ใดเลย (รวม updated_at)
      if ('status' in data && data.status !== task.status && NEXT_STATUS[task.status] !== data.status) {
        throw fail(409, `เปลี่ยนสถานะจาก ${task.status} เป็น ${data.status} ไม่ได้ (ต้องทีละขั้น todo → doing → done)`, { type: 'https://example.com/problems/invalid-status-transition' });
      }
      if ('title' in data && repo.titleTaken(task.project_id, data.title, task.id)) throw fail(422, 'มีข้อมูลบางช่องไม่ถูกต้อง', { errors: { title: [DUPLICATE] } });
      return repo.updateTask(task, data);
    },
    remove: (task) => repo.removeTask(task),
  };
}
