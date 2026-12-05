import TaskItem from './TaskItem.jsx'

function TaskList({ tasks, onChangeStatus }) {
  return (
    <ul className="task-list">
      {tasks.map((task) => (
        <TaskItem key={task.id} task={task} onChangeStatus={onChangeStatus} />
      ))}
    </ul>
  )
}

export default TaskList
