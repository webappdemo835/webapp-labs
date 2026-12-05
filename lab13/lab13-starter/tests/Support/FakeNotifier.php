<?php

namespace Tests\Support;

use App\Models\User;
use App\Notifications\Notifier;

/**
 * Notifier ปลอม: จดว่าถูกเรียกกี่ครั้ง ถึงใคร ด้วยข้อความอะไร (ไม่ส่งจริง)
 */
final class FakeNotifier implements Notifier
{
    /** @var list<array{to: User, message: string}> */
    public array $sent = [];

    public function __construct(private bool $ok = true) {}

    public function send(User $to, string $message): array
    {
        $this->sent[] = ['to' => $to, 'message' => $message];

        return ['ok' => $this->ok, 'provider' => 'fake'];
    }
}
