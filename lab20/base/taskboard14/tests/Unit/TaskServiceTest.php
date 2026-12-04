<?php

namespace Tests\Unit;

use App\Exceptions\DuplicateTaskTitle;
use App\Exceptions\InvalidStatusTransition;
use App\Exceptions\InvalidTaskTitle;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\Notifier;
use App\Services\TaskService;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Debug\ExceptionHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeNotifier;
use Tests\Support\InMemoryTaskRepository;
use Tests\Support\RecordingExceptionHandler;
use Tests\Support\ThrowingNotifier;

/**
 * Service Test แบบ PHPUnit ล้วน: ไม่บูต Laravel ไม่ต่อฐานข้อมูล ไม่ใช้ facade
 * ครอบคลุมสถานการณ์ S1–S11 ของการบ้าน (ชื่อเมธอดขึ้นต้นด้วยเลขสถานการณ์)
 */
#[Group('other')]
final class TaskServiceTest extends TestCase
{
    private InMemoryTaskRepository $repo;

    private FakeNotifier $notifier;

    private Repository $cache;

    private RecordingExceptionHandler $handler;

    private TaskService $service;

    private User $somying;

    protected function setUp(): void
    {
        // report() ของ Laravel ส่งต่อให้ ExceptionHandler ใน Container → ใส่ตัวจดไว้แทน
        Container::setInstance($container = new Container);
        $container->instance(ExceptionHandler::class, $this->handler = new RecordingExceptionHandler);

        $this->repo = new InMemoryTaskRepository;
        $this->notifier = new FakeNotifier;
        $this->cache = new Repository(new ArrayStore);
        $this->service = $this->makeService($this->notifier);
        $this->somying = $this->user(2, 'สมหญิง');
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
    }

    // ----- S1–S3 สถานะ -----

    public static function validMoves(): array
    {
        return ['todo → doing' => ['todo', 'doing'], 'doing → done' => ['doing', 'done']];
    }

    #[DataProvider('validMoves')]
    public function test_s1_change_status_one_step_forward(string $from, string $to): void
    {
        $task = $this->task(status: $from);

        $this->service->changeStatus($task, $to);

        $this->assertSame($to, $task->status);
        $this->assertSame($to, $this->repo->find($task->id)->status);
    }

    public static function invalidMoves(): array
    {
        return [
            'todo → done' => ['todo', 'done'],
            'doing → todo' => ['doing', 'todo'],
            'done → doing' => ['done', 'doing'],
            'done → todo' => ['done', 'todo'],
        ];
    }

    #[DataProvider('invalidMoves')]
    public function test_s2_invalid_move_throws_and_keeps_status(string $from, string $to): void
    {
        $task = $this->task(status: $from);

        try {
            $this->service->changeStatus($task, $to);
            $this->fail('ต้องโยน InvalidStatusTransition');
        } catch (InvalidStatusTransition $e) {
            $this->assertSame("ห้ามเปลี่ยน {$from} เป็น {$to}", $e->getMessage());
        }

        $this->assertSame($from, $this->repo->find($task->id)->status);
    }

    public function test_s3_update_with_invalid_status_saves_nothing(): void
    {
        $task = $this->task(title: 'ชื่อเดิม', status: 'todo');

        try {
            $this->service->update($task, ['title' => 'ชื่อใหม่', 'status' => 'done']);
            $this->fail('ต้องโยน InvalidStatusTransition');
        } catch (InvalidStatusTransition) {
        }

        $saved = $this->repo->find($task->id);
        $this->assertSame('ชื่อเดิม', $saved->title);
        $this->assertSame('todo', $saved->status);
    }

    // ----- S4–S6 ชื่องาน -----

    public static function blankTitles(): array
    {
        return ['ว่าง' => [''], 'ช่องว่างล้วน' => ['   '], 'tab และขึ้นบรรทัด' => ["\t\r\n"]];
    }

    #[DataProvider('blankTitles')]
    public function test_s4_blank_title_is_rejected(string $title): void
    {
        $this->expectException(InvalidTaskTitle::class);
        $this->expectExceptionMessage('ชื่องานต้องไม่ว่าง');

        $this->service->create(['project_id' => 1, 'title' => $title]);
    }

    public function test_s5_thai_title_of_100_chars_passes_and_101_fails(): void
    {
        $task = $this->service->create(['project_id' => 1, 'title' => str_repeat('ก', 100)]);
        $this->assertSame(100, mb_strlen($task->title));

        $this->expectException(InvalidTaskTitle::class);
        $this->expectExceptionMessage('ชื่องานยาวเกิน 100 ตัวอักษร');
        $this->service->create(['project_id' => 1, 'title' => str_repeat('ก', 101)]);
    }

    public function test_s6_duplicate_title_in_same_project_is_rejected(): void
    {
        $this->service->create(['project_id' => 1, 'title' => 'ออกแบบหน้าแรก']);

        $this->expectException(DuplicateTaskTitle::class);
        $this->service->create(['project_id' => 1, 'title' => '  ออกแบบหน้าแรก ']); // ตัดช่องว่างแล้วซ้ำ
    }

    public function test_s6_same_title_in_another_project_passes(): void
    {
        $this->service->create(['project_id' => 1, 'title' => 'ออกแบบหน้าแรก']);
        $task = $this->service->create(['project_id' => 2, 'title' => 'ออกแบบหน้าแรก']);

        $this->assertSame(2, $task->project_id);
    }

    // ----- S7–S8 ความคืบหน้า + แคช -----

    public function test_s7_progress_with_tasks_and_without_tasks(): void
    {
        $this->task(title: 'ก', status: 'done');
        $this->task(title: 'ข', status: 'doing');
        $this->task(title: 'ค', status: 'todo');

        $this->assertSame(33, $this->service->progressOf($this->project(1)));
        $this->assertSame(0, $this->service->progressOf($this->project(3)));
    }

    public function test_s8_cache_is_cleared_after_create(): void
    {
        $this->task(title: 'ก', status: 'done');
        $this->assertSame(100, $this->service->progressOf($this->project(1))); // เก็บในแคชแล้ว

        $this->service->create(['project_id' => 1, 'title' => 'ข']);

        $this->assertSame(50, $this->service->progressOf($this->project(1)));
    }

    public function test_s8_cache_is_cleared_after_change_status(): void
    {
        $task = $this->task(title: 'ก', status: 'doing');
        $this->task(title: 'ข', status: 'todo');
        $this->assertSame(0, $this->service->progressOf($this->project(1)));

        $this->service->changeStatus($task, 'done');

        $this->assertSame(50, $this->service->progressOf($this->project(1)));
    }

    public function test_s8_cache_is_cleared_after_delete(): void
    {
        $done = $this->task(title: 'ก', status: 'done');
        $this->task(title: 'ข', status: 'todo');
        $this->assertSame(50, $this->service->progressOf($this->project(1)));

        $this->service->delete($done);

        $this->assertNull($this->repo->find($done->id));
        $this->assertSame(0, $this->service->progressOf($this->project(1)));
    }

    public function test_s8_cache_failure_after_save_is_reported_and_status_kept(): void
    {
        // แคชที่ล้างไม่ได้ (จำลอง Redis ล่ม) — บันทึกแล้วต้องไม่ย้อน และไม่มี exception หลุด
        $brokenCache = new class(new ArrayStore) extends Repository
        {
            public function forget($key)
            {
                throw new \RuntimeException('cache down');
            }
        };
        $service = new TaskService($this->repo, $this->notifier, $brokenCache);
        $task = $this->task(title: 'ก', status: 'todo', assignee: $this->somying);

        $service->changeStatus($task, 'doing');

        $this->assertSame('doing', $this->repo->find($task->id)->status);
        $this->assertCount(1, $this->handler->reported);
        $this->assertCount(1, $this->notifier->sent); // ยังแจ้งเตือนต่อ
    }

    // ----- S9–S11 แจ้งเตือน -----

    public function test_s9_notifies_assignee_once_after_status_change(): void
    {
        $task = $this->task(title: 'ทดสอบบนมือถือ', status: 'todo', assignee: $this->somying);

        $this->service->changeStatus($task, 'doing');

        $this->assertCount(1, $this->notifier->sent);
        $this->assertSame($this->somying, $this->notifier->sent[0]['to']);
        $this->assertSame('งาน "ทดสอบบนมือถือ" เปลี่ยนเป็น doing', $this->notifier->sent[0]['message']);
    }

    public function test_s9_new_assignee_with_status_change_does_not_notify_previous_assignee(): void
    {
        // relation assignee ของสมหญิงโหลดค้างไว้ แล้วแก้ผู้รับผิดชอบเป็นสมศักดิ์พร้อมเปลี่ยนสถานะ
        // ต้องส่ง 1 ครั้งถึงสมศักดิ์ (คนใหม่) และไม่ส่งถึงสมหญิง (คนเดิม)
        $somsak = $this->user(3, 'สมศักดิ์');
        $task = $this->taskLoadingAssigneeFrom([2 => $this->somying, 3 => $somsak], assignee: $this->somying);

        $this->service->update($task, ['status' => 'doing', 'assignee_id' => 3]);

        $saved = $this->repo->find($task->id);
        $this->assertSame('doing', $saved->status);
        $this->assertSame(3, $saved->assignee_id);
        $this->assertCount(1, $this->notifier->sent);
        $this->assertSame($somsak, $this->notifier->sent[0]['to']);
        $this->assertSame('งาน "งานทดสอบ" เปลี่ยนเป็น doing', $this->notifier->sent[0]['message']);
        $this->assertSame([], $this->handler->reported);
    }

    public function test_s10_no_notification_when_change_fails(): void
    {
        $task = $this->task(status: 'todo', assignee: $this->somying);

        try {
            $this->service->changeStatus($task, 'done');
        } catch (InvalidStatusTransition) {
        }

        $this->assertCount(0, $this->notifier->sent);
    }

    public function test_s10_no_notification_without_assignee(): void
    {
        $task = $this->task(status: 'todo');

        $this->service->changeStatus($task, 'doing');

        $this->assertSame('doing', $this->repo->find($task->id)->status);
        $this->assertCount(0, $this->notifier->sent);
    }

    public function test_s11_throwing_notifier_keeps_status_and_clears_cache(): void
    {
        $service = $this->makeService(new ThrowingNotifier);
        $task = $this->task(title: 'ก', status: 'doing', assignee: $this->somying);
        $this->assertSame(0, $service->progressOf($this->project(1)));

        $service->changeStatus($task, 'done'); // ต้องไม่มี exception หลุดออกมา

        $this->assertSame('done', $this->repo->find($task->id)->status);
        $this->assertSame(100, $service->progressOf($this->project(1)));
        $this->assertCount(1, $this->handler->reported); // ถูก report ลง log
    }

    public function test_s11_notifier_returning_not_ok_is_reported_only(): void
    {
        $service = $this->makeService(new FakeNotifier(ok: false));
        $task = $this->task(status: 'todo', assignee: $this->somying);

        $service->changeStatus($task, 'doing');

        $this->assertSame('doing', $this->repo->find($task->id)->status);
        $this->assertCount(1, $this->handler->reported);
    }

    // ----- ตัวช่วย -----

    private function makeService(Notifier $notifier): TaskService
    {
        return new TaskService($this->repo, $notifier, $this->cache);
    }

    /** สร้างงานในที่เก็บโดยตรง (ตั้งสถานะเริ่มต้นตามที่เทสต์ต้องการ) */
    private function task(string $title = 'งานทดสอบ', string $status = 'todo', ?User $assignee = null, int $projectId = 1): Task
    {
        $task = $this->repo->create(['project_id' => $projectId, 'title' => $title, 'assignee_id' => $assignee?->id]);
        $task->status = $status;
        $this->repo->save($task);
        if ($assignee !== null) {
            $task->setRelation('assignee', $assignee);
        }

        return $task;
    }

    /**
     * งานที่โหลด relation assignee จาก assignee_id ปัจจุบันด้วยรายชื่อในเทสต์แทน query ของ Eloquent
     * (เทสต์นี้ไม่ต่อฐานข้อมูล) — relation ที่ตั้งไว้แล้วยังค้างอยู่จนกว่าจะ unsetRelation เหมือน Eloquent จริง
     *
     * @param  array<int, User>  $users
     */
    private function taskLoadingAssigneeFrom(array $users, User $assignee): Task
    {
        $task = new class extends Task
        {
            /** @var array<int, User> */
            public array $users = [];

            protected function getRelationshipFromMethod($method)
            {
                if ($method !== 'assignee') {
                    return parent::getRelationshipFromMethod($method);
                }
                $this->setRelation('assignee', $this->users[$this->assignee_id] ?? null);

                return $this->getRelation('assignee');
            }
        };
        $task->users = $users;
        $task->fill(['project_id' => 1, 'title' => 'งานทดสอบ', 'assignee_id' => $assignee->id]);
        $task->status = 'todo';
        $task->id = 1;
        $task->exists = true;
        $task->syncOriginal();
        $this->repo->save($task);
        $task->setRelation('assignee', $assignee);

        return $task;
    }

    private function user(int $id, string $name): User
    {
        $user = new User(['name' => $name, 'email' => "user{$id}@example.com"]);
        $user->id = $id;

        return $user;
    }

    private function project(int $id): Project
    {
        $project = new Project(['name' => "โปรเจกต์ {$id}"]);
        $project->id = $id;

        return $project;
    }
}
