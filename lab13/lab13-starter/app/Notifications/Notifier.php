<?php

namespace App\Notifications;

use App\Models\User;

/**
 * ผู้ส่งแจ้งเตือนที่เปลี่ยน Provider ได้โดยไม่แก้ Service (ห้ามแก้ลายเซ็น)
 * คืนค่า ['ok' => bool, 'provider' => string]
 */
interface Notifier
{
    public function send(User $to, string $message): array;
}
