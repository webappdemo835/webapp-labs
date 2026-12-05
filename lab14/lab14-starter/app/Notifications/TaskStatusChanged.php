<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * แจ้งผู้รับผิดชอบว่างานเปลี่ยนสถานะ — ส่งเข้าคิว (ShouldQueue) และเข้าคิวหลัง commit เท่านั้น
 */
class TaskStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $message)
    {
        $this->afterCommit();
    }

    /** ช่องทางที่ส่ง: อีเมล + ตาราง notifications (กระดิ่งบนหน้าเว็บ) */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('สถานะงานเปลี่ยนแล้ว')
            ->greeting("สวัสดีคุณ{$notifiable->name}")
            ->line($this->message)
            ->action('เปิดระบบจัดการงาน', route('tasks.index'))
            ->salutation('ระบบจัดการงาน Taskboard');
    }

    /** ข้อมูลที่เก็บในคอลัมน์ data ของตาราง notifications */
    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message];
    }
}
