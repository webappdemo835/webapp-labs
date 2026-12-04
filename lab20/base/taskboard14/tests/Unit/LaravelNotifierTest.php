<?php

namespace Tests\Unit;

use App\Models\User;
use App\Notifications\LaravelNotifier;
use App\Notifications\TaskStatusChanged;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * บูต Laravel แต่ไม่แตะฐานข้อมูล: Notification::fake() จดว่า "ตั้งใจส่ง" อะไรถึงใคร
 * (ไม่ได้พิสูจน์ว่าเข้าคิวจริงหรืออีเมลถึง — ส่วนนั้นดูจากผล queue:work และ Mailpit)
 */
#[Group('other')]
final class LaravelNotifierTest extends TestCase
{
    public function test_sends_task_status_changed_to_the_given_user(): void
    {
        Notification::fake();
        $somying = $this->user(2, 'สมหญิง');
        $somsak = $this->user(3, 'สมศักดิ์');

        $result = (new LaravelNotifier)->send($somying, 'งาน "ทดสอบบนมือถือ" เปลี่ยนเป็น doing');

        $this->assertSame(['ok' => true, 'provider' => 'mail'], $result);
        Notification::assertSentTo(
            $somying,
            TaskStatusChanged::class,
            fn (TaskStatusChanged $n, array $channels) => $n->message === 'งาน "ทดสอบบนมือถือ" เปลี่ยนเป็น doing'
                && $channels === ['mail', 'database'],
        );
        Notification::assertNotSentTo($somsak, TaskStatusChanged::class);
        Notification::assertSentTimes(TaskStatusChanged::class, 1);
    }

    public function test_task_status_changed_is_queued_after_commit(): void
    {
        $notification = new TaskStatusChanged('ข้อความ');

        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertTrue($notification->afterCommit);
    }

    private function user(int $id, string $name): User
    {
        $user = new User(['name' => $name, 'email' => "user{$id}@example.com"]);
        $user->id = $id;

        return $user;
    }
}
