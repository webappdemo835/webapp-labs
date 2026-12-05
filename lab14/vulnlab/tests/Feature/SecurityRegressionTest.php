<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

/**
 * ชุดทดสอบ regression ของช่องโหว่ 3 จุด (แจกสมบูรณ์ — อ่านได้ ไม่ต้องแก้)
 *   ก่อนแก้: ทั้ง 3 กลุ่มต้อง "ไม่ผ่าน" (F = assertion ไม่ผ่าน พร้อมข้อความ "ช่องโหว่ V...")
 *   หลังแก้แต่ละจุด: กลุ่มนั้นผ่าน   รันทีละกลุ่ม:  php artisan test --group=v1  (หรือ v2, v3)
 * ถ้าเห็น E (error) ที่ขึ้นต้นด้วย "หยุด" แปลว่าปัญหาอยู่ที่การติดตั้ง/ฐานข้อมูล ไม่ใช่ช่องโหว่ — แก้การติดตั้งก่อน
 *
 * ทุกเทสต์ใช้ฐาน taskboard_vuln_test (ด่านใน tests/TestCase.php) และข้อมูลตั้งต้นจาก DatabaseSeeder:
 *   ผู้ใช้ 1 สมชาย (admin) · 2 สมหญิง (member) · 3 สมศรี (guest)
 *   โปรเจกต์ 1 "ทีมสมชาย" (สมาชิกทั้งสามคน) งาน 1–3 · โปรเจกต์ 2 "โครงการลับของสมชาย" (สมชายคนเดียว) งาน 4–5
 */
class SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    /** migrate:fresh แล้วรัน DatabaseSeeder ครั้งเดียว แต่ละเทสต์ทำใน transaction ที่ย้อนกลับเมื่อจบ */
    protected bool $seed = true;

    private const SOMCHAI = 1;

    private const SOMYING = 2;

    private const SOMSRI = 3;

    /** payload ของ V1: สร้างแถบข้อความบนหน้า (ไม่อ่าน document.cookie หรือข้อมูลเซสชัน) */
    private const XSS_PAYLOAD = '<img src=x onerror="const d=document.createElement(\'div\');d.className=\'attack-banner\';d.textContent=\'สคริปต์ของผู้โจมตีทำงาน\';document.body.prepend(d)">';

    /** payload ของ V2: ต่อผลค้นหากับตาราง private_notes (ข้อความสมมติ) */
    private const UNION_PAYLOAD = "' UNION SELECT id, title, 'note' FROM private_notes --";

    /** ข้อความใน private_notes ที่ห้ามโผล่ในหน้าค้นหา */
    private const PRIVATE_NOTE_TEXTS = ['เพดานงบโครงการลับ (สมมติ)', 'ผู้สนับสนุนที่ยังไม่ประกาศ (สมมติ)'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertFixturePresent();
    }

    // ===================== V1 Stored XSS =====================

    #[Group('v1')]
    public function test_v1_comment_is_shown_as_text_not_html(): void
    {
        $this->actingAs($this->user(self::SOMYING))
            ->post('/tasks/1/comments', ['body' => self::XSS_PAYLOAD])
            ->assertRedirect('/tasks/1');

        // สมชายเปิดหน้างาน 1 (ผู้เสียหายของ stored XSS คือคนที่เปิดหน้านั้นทีหลัง)
        $res = $this->actingAs($this->user(self::SOMCHAI))->get('/tasks/1');
        $res->assertOk();

        $this->assertFalse(str_contains($res->getContent(), self::XSS_PAYLOAD),
            'ช่องโหว่ V1: ความเห็นถูกส่งออกเป็น HTML ดิบ (แท็ก <img onerror=...> อยู่ในหน้าตามตัวอักษร) — เบราว์เซอร์จะรันสคริปต์นี้');
        $this->assertFalse(str_contains($res->getContent(), '<img src=x onerror='),
            'ช่องโหว่ V1: ยังมีแท็ก <img ... onerror=...> แบบดิบในหน้า');
        $res->assertSee(e(self::XSS_PAYLOAD), false); // ต้องเห็นเป็นข้อความที่ escape แล้ว (&lt;img ...)
    }

    // ===================== V2 SQL Injection =====================

    #[Group('v2')]
    public function test_v2a_normal_search_still_works(): void
    {
        $somying = $this->user(self::SOMYING);

        $res = $this->actingAs($somying)->get('/tasks/search?q='.urlencode('แผน'));
        $res->assertOk();
        $this->assertContains(2, $this->taskIds($res), 'V2(a): สมหญิงค้น "แผน" ต้องได้งาน id 2 (แผนทดสอบ)');

        $res = $this->actingAs($somying)->get('/tasks/search?q='.urlencode("O'Brien"));
        $res->assertOk();
        $this->assertFalse(str_contains($res->getContent(), 'ฐานข้อมูลตอบ error'),
            "ช่องโหว่ V2(a): ค้นชื่อที่มีเครื่องหมาย ' (O'Brien) แล้ว SQL พัง — คำค้นถูกต่อเป็นส่วนหนึ่งของคำสั่ง SQL");
        $this->assertContains(3, $this->taskIds($res), "V2(a): สมหญิงค้น \"O'Brien\" ต้องได้งาน id 3");
    }

    #[Group('v2')]
    public function test_v2b_union_payload_is_treated_as_plain_text(): void
    {
        $res = $this->actingAs($this->user(self::SOMYING))->get('/tasks/search?q='.urlencode(self::UNION_PAYLOAD));
        $res->assertOk();

        foreach (self::PRIVATE_NOTE_TEXTS as $text) {
            $this->assertFalse(str_contains($res->getContent(), $text),
                "ช่องโหว่ V2(b): payload UNION อ่านตาราง private_notes ได้ (เห็น \"$text\")");
        }
        $this->assertFalse(str_contains($res->getContent(), 'ฐานข้อมูลตอบ error'),
            'ช่องโหว่ V2(b): payload ทำให้ SQL error — คำค้นยังถูกต่อเป็นคำสั่ง SQL');
        $this->assertSame([], $this->taskIds($res),
            'V2(b): payload ต้องเป็นคำค้นธรรมดาที่ไม่ตรงชื่องานใด (ผลลัพธ์ว่าง)');
    }

    #[Group('v2')]
    public function test_v2c_search_only_returns_tasks_of_member_projects(): void
    {
        $ids = $this->taskIds($this->actingAs($this->user(self::SOMYING))->get('/tasks/search?q='.urlencode('แผน'))->assertOk());
        $this->assertNotContains(4, $ids,
            'ช่องโหว่ V2(c): สมหญิงค้น "แผน" แล้วเห็นงาน id 4 ของโปรเจกต์ 2 ที่ไม่ได้เป็นสมาชิก (ค้นหาไม่กรองตามสมาชิกโปรเจกต์)');
        $this->assertContains(2, $ids, 'V2(c): สมหญิงยังต้องเห็นงาน id 2 ของโปรเจกต์ตัวเอง');

        $ids = $this->taskIds($this->actingAs($this->user(self::SOMCHAI))->get('/tasks/search?q='.urlencode('แผน'))->assertOk());
        $this->assertSame([2, 4], $ids, 'V2(c): สมชาย (admin) ค้น "แผน" ต้องได้งาน id 2 และ 4');
    }

    // ===================== V3 Broken Access Control =====================

    #[Group('v3')]
    public function test_v3_list_shows_only_tasks_of_member_projects(): void
    {
        $expected = [self::SOMYING => [1, 2, 3], self::SOMSRI => [1, 2, 3], self::SOMCHAI => [1, 2, 3, 4, 5]];

        foreach ($expected as $userId => $ids) {
            $res = $this->actingAs($this->user($userId))->get('/tasks');
            $res->assertOk();
            $this->assertSame($ids, $this->taskIds($res),
                'ช่องโหว่ V3 (รายการ): '.$this->user($userId)->name.' ต้องเห็นเฉพาะงาน id '.implode(', ', $ids));
        }
    }

    #[Group('v3')]
    public function test_v3_read_other_project_task_is_forbidden(): void
    {
        $this->assertStatus(403, $this->actingAs($this->user(self::SOMYING))->get('/tasks/4'),
            'ช่องโหว่ V3 (อ่าน): สมหญิงเปิด /tasks/4 ของโปรเจกต์ที่ไม่ได้เป็นสมาชิกได้');
        $this->assertStatus(403, $this->actingAs($this->user(self::SOMSRI))->get('/tasks/4'),
            'ช่องโหว่ V3 (อ่าน): สมศรีเปิด /tasks/4 ของโปรเจกต์ที่ไม่ได้เป็นสมาชิกได้');
        $this->assertStatus(200, $this->actingAs($this->user(self::SOMCHAI))->get('/tasks/4'),
            'V3 (อ่าน): สมชาย (admin) ต้องเปิด /tasks/4 ได้');
        $this->assertStatus(200, $this->actingAs($this->user(self::SOMYING))->get('/tasks/1'),
            'V3 (อ่าน): สมหญิงต้องเปิด /tasks/1 ของโปรเจกต์ตัวเองได้');
        $this->assertStatus(200, $this->actingAs($this->user(self::SOMSRI))->get('/tasks/1'),
            'V3 (อ่าน): สมศรี (guest) ต้องอ่าน /tasks/1 ของโปรเจกต์ตัวเองได้');
    }

    #[Group('v3')]
    public function test_v3_update_is_limited_to_member_and_admin(): void
    {
        $change = ['title' => 'ถูกแก้โดยผู้ทดสอบ', 'status' => 'done'];

        $before = $this->taskRow(4);
        $this->assertStatus(403, $this->actingAs($this->user(self::SOMYING))->patchJson('/tasks/4', $change),
            'ช่องโหว่ V3 (แก้): สมหญิงแก้งาน id 4 ของโปรเจกต์ที่ไม่ได้เป็นสมาชิกได้');
        $this->assertEquals($before, $this->taskRow(4), 'ช่องโหว่ V3 (แก้): ข้อมูลงาน id 4 ในฐานข้อมูลถูกเปลี่ยน');

        $before = $this->taskRow(1);
        $this->assertStatus(403, $this->actingAs($this->user(self::SOMSRI))->patchJson('/tasks/1', $change),
            'ช่องโหว่ V3 (แก้): สมศรี (guest) แก้งาน id 1 ได้ — guest ต้องอ่านอย่างเดียว');
        $this->assertEquals($before, $this->taskRow(1), 'ช่องโหว่ V3 (แก้): ข้อมูลงาน id 1 ถูกเปลี่ยนโดย guest');

        $this->assertStatus(200, $this->actingAs($this->user(self::SOMYING))->patchJson('/tasks/1', $change),
            'V3 (แก้): สมหญิง (member) ต้องแก้งาน id 1 ของโปรเจกต์ตัวเองได้');
        $this->assertSame('ถูกแก้โดยผู้ทดสอบ', $this->taskRow(1)->title, 'V3 (แก้): ชื่องาน id 1 ต้องเปลี่ยนตามที่สมหญิงแก้');

        $this->assertStatus(200, $this->actingAs($this->user(self::SOMCHAI))->patchJson('/tasks/1', ['title' => 'แก้โดยสมชาย', 'status' => 'doing']),
            'V3 (แก้): สมชาย (admin) ต้องแก้งาน id 1 ได้');
    }

    #[Group('v3')]
    public function test_v3_delete_is_limited_to_member_and_admin(): void
    {
        $this->assertStatus(403, $this->actingAs($this->user(self::SOMYING))->deleteJson('/tasks/4'),
            'ช่องโหว่ V3 (ลบ): สมหญิงลบงาน id 4 ของโปรเจกต์ที่ไม่ได้เป็นสมาชิกได้');
        $this->assertNotNull($this->taskRow(4), 'ช่องโหว่ V3 (ลบ): งาน id 4 หายจากฐานข้อมูล');

        $this->assertStatus(403, $this->actingAs($this->user(self::SOMSRI))->deleteJson('/tasks/1'),
            'ช่องโหว่ V3 (ลบ): สมศรี (guest) ลบงาน id 1 ได้ — guest ต้องอ่านอย่างเดียว');
        $this->assertNotNull($this->taskRow(1), 'ช่องโหว่ V3 (ลบ): งาน id 1 ถูกลบโดย guest');

        $this->assertStatus(204, $this->actingAs($this->user(self::SOMYING))->deleteJson('/tasks/1'),
            'V3 (ลบ): สมหญิง (member) ต้องลบงาน id 1 ของโปรเจกต์ตัวเองได้');
        $this->assertNull($this->taskRow(1), 'V3 (ลบ): งาน id 1 ต้องหายจากฐานข้อมูลหลังสมหญิงลบ');
    }

    // ===================== ตัวช่วย =====================

    /** ด่านที่ 2 (ต่อจาก assertSafeTestDatabase): ข้อมูลตั้งต้นต้องครบก่อนตัดสินว่ามีช่องโหว่หรือไม่ */
    private function assertFixturePresent(): void
    {
        $ok = DB::table('users')->whereIn('email', ['somchai@example.com', 'somying@example.com', 'somsri@example.com'])->count() === 3
            && DB::table('projects')->whereIn('id', [1, 2])->count() === 2
            && DB::table('project_user')->count() === 4
            && DB::table('tasks')->whereIn('id', [1, 2, 3, 4, 5])->count() === 5
            && DB::table('private_notes')->count() === 2
            && DB::table('tasks')->where('id', 3)->value('title') === "รายงานของ O'Brien";

        if (! $ok) {
            throw new RuntimeException('หยุด: ข้อมูลตั้งต้น (fixture) ของฐาน taskboard_vuln_test ไม่ครบ — เป็นปัญหาการติดตั้ง ไม่ใช่ผลของช่องโหว่ (ตรวจ database/seeders/DatabaseSeeder.php แล้วรันใหม่)');
        }
    }

    private function user(int $id): User
    {
        return User::findOrFail($id);
    }

    /** id ของงานที่หน้านั้นแสดง (แถวตารางมี data-task-id="...") เรียงจากน้อยไปมาก */
    private function taskIds(TestResponse $res): array
    {
        preg_match_all('/data-task-id="(\d+)"/', (string) $res->getContent(), $m);
        $ids = array_values(array_unique(array_map('intval', $m[1])));
        sort($ids);

        return $ids;
    }

    private function taskRow(int $id): ?object
    {
        return DB::table('tasks')->where('id', $id)->first(['id', 'project_id', 'title', 'status', 'updated_at']);
    }

    private function assertStatus(int $expected, TestResponse $res, string $message): void
    {
        $this->assertSame($expected, $res->getStatusCode(), $message);
    }
}
