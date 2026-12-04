<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/** แจ้งผู้รับผิดชอบว่าสถานะงานเปลี่ยน — ส่งเฉพาะ id + สถานะ (ไม่ส่งชื่องาน) ผ่านช่องส่วนตัวของผู้รับ */
class TaskStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public int $taskId,
        public string $status,
        public int $notifyUserId,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('App.Models.User.'.$this->notifyUserId)];
    }

    public function broadcastAs(): string
    {
        return 'task.status.changed';
    }

    public function broadcastWith(): array
    {
        return ['task_id' => $this->taskId, 'status' => $this->status];
    }
}
