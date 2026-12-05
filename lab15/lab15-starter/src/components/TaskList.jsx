// ส่วน A ขั้น 7: เรียงรายการด้วย map + key={task.id}; props: tasks (อาร์เรย์)
// TODO: import TaskItem จาก './TaskItem.jsx' แล้วแทนบรรทัด data-count ด้วย tasks.map(...)
function TaskList({ tasks }) {
  return <ul className="task-list" data-count={tasks.length}></ul>
}

export default TaskList
