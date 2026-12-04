<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * เตือนผู้รับผิดชอบว่างานครบกำหนดพรุ่งนี้ (คำสั่ง tasks:remind-due เป็นผู้ส่ง)
 * เก็บแค่ชื่องานและวันที่ (ข้อความธรรมดา) จึงไม่ต้องอ่านแถวงานซ้ำตอน worker ทำงาน
 */
class TaskDueSoon extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $dueDate,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("งานครบกำหนดพรุ่งนี้: {$this->title}")
            ->greeting("สวัสดีคุณ{$notifiable->name}")
            ->line($this->message())
            ->action('เปิดระบบจัดการงาน', route('tasks.index'))
            ->salutation('ระบบจัดการงาน Taskboard');
    }

    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message()];
    }

    private function message(): string
    {
        return "งาน \"{$this->title}\" ครบกำหนดพรุ่งนี้ ({$this->dueDate})";
    }
}
