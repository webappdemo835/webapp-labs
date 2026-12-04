<?php

namespace Tests\Support;

use App\Models\User;
use App\Notifications\Notifier;
use RuntimeException;

/**
 * Notifier ที่ล้มทุกครั้ง (จำลองระบบส่งอีเมล/คิวล่ม)
 */
final class ThrowingNotifier implements Notifier
{
    public function send(User $to, string $message): array
    {
        throw new RuntimeException('ระบบแจ้งเตือนล่ม');
    }
}
