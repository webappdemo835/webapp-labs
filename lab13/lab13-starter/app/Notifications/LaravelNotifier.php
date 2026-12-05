<?php

namespace App\Notifications;

use App\Models\User;

/**
 * Notifier ตัวจริง: ส่ง TaskStatusChanged ผ่านระบบ Notification ของ Laravel
 * (ช่องทาง mail + database ผ่านคิว) — ค่า ok = true แปลว่าส่งเข้าคิวแล้ว ไม่ได้แปลว่าผู้รับได้อ่าน
 */
final class LaravelNotifier implements Notifier
{
    public function send(User $to, string $message): array
    {
        $to->notify(new TaskStatusChanged($message));

        return ['ok' => true, 'provider' => 'mail'];
    }
}
