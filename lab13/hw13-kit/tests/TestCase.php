<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * (hw13-kit) คลาสแม่ของทุกเทสต์ — วางทับ tests/TestCase.php ของกลุ่ม แล้วแก้ GROUP ใน 2 ค่าคงที่ข้างล่าง
 * มีด่านกันลบฐานข้อมูลผิด 2 ชั้น
 *   ชั้น 1 (PostgreSQL): role GROUP_api_test_app ไม่มี CONNECT บน GROUP_api และไม่ใช่ superuser (database/sql/GROUP_api_test_db.sql)
 *   ชั้น 2 (ไฟล์นี้): ตรวจ 7 ข้อก่อน trait ฐานข้อมูลตัวใดจะทำงาน (RefreshDatabase = migrate:fresh = ลบทุกตาราง)
 * ผิดข้อใดโยน RuntimeException("หยุดก่อน migrate: ...") ก่อนมีคำสั่ง SQL ที่ลบอะไร
 */
abstract class TestCase extends BaseTestCase
{
    /** ฐานและ role เดียวที่อนุญาตให้เทสต์ใช้ — ตรงตัว (ไม่ใช่แค่ "ลงท้าย _test": ชื่ออย่าง prod_test ก็ลงท้ายแบบนั้น) */
    private const ALLOWED_DB = 'GROUP_api_test';         // ← แก้ GROUP เป็นชื่อกลุ่ม (ตรงกับ phpunit.xml และไฟล์ SQL)

    private const ALLOWED_ROLE = 'GROUP_api_test_app';   // ← แก้ GROUP

    private const ALLOWED_HOSTS = ['127.0.0.1'];

    private const DB_TRAITS = [RefreshDatabase::class, DatabaseMigrations::class, DatabaseTruncation::class, DatabaseTransactions::class];

    /** ด่านทำงานก่อน trait ฐานข้อมูลทุกตัว (ไม่ผูกกับ hook ของ RefreshDatabase อย่างเดียว) */
    protected function setUpTraits()
    {
        if (array_intersect(self::DB_TRAITS, class_uses_recursive(static::class)) !== []) {
            $this->assertSafeTestDatabase();
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        // เทสต์ไม่ออกเครือข่ายจริง: คำขอ HTTP ที่ไม่ได้ Http::fake() ไว้จะโยนข้อยกเว้นทันที (ไม่เรียก partner-sim)
        Http::preventStrayRequests();
    }

    private function assertSafeTestDatabase(): void
    {
        $stop = fn (string $why) => throw new RuntimeException("หยุดก่อน migrate: {$why}");
        $name = config('database.default');
        $cfg = config("database.connections.{$name}", []);

        // 1) APP_ENV ต้องเป็น testing
        if (! $this->app->environment('testing')) {
            $stop('APP_ENV='.$this->app->environment().' (ต้องเป็น testing)');
        }
        // 2) config ต้องไม่ถูก cache (ถ้า cache ค่าใน phpunit.xml ไม่มีผล)
        if ($this->app->configurationIsCached()) {
            $stop('config ถูก cache ไว้ — รัน php artisan config:clear ก่อน');
        }
        // 3) connection ต้องเป็น pgsql
        if ($name !== 'pgsql') {
            $stop("connection={$name} (ต้องเป็น pgsql)");
        }
        // 4) host ต้องอยู่ในรายการ
        if (! in_array($cfg['host'] ?? '', self::ALLOWED_HOSTS, true)) {
            $stop('host='.($cfg['host'] ?? '?').' (อนุญาตเฉพาะ '.implode(', ', self::ALLOWED_HOSTS).')');
        }
        // 5) ชื่อฐานใน config ต้องตรงตัว
        if (($cfg['database'] ?? '') !== self::ALLOWED_DB) {
            $stop('database='.($cfg['database'] ?? '?').' (อนุญาตเฉพาะ '.self::ALLOWED_DB.')');
        }

        // ถามฐานที่ต่ออยู่จริง (ไม่เชื่อแค่ config)
        $row = DB::selectOne('select current_database() as db, current_user as usr, '
            .'(select rolsuper from pg_roles where rolname = current_user) as su');
        // 6) current_database() และ current_user ต้องตรงตัว
        if ($row->db !== self::ALLOWED_DB || $row->usr !== self::ALLOWED_ROLE) {
            $stop("ต่อจริงได้ db={$row->db} user={$row->usr} (ต้องเป็น ".self::ALLOWED_DB.' / '.self::ALLOWED_ROLE.')');
        }
        // 7) role ต้องไม่ใช่ superuser
        if ($row->su) {
            $stop("role {$row->usr} เป็น superuser — ห้ามใช้รันเทสต์");
        }
    }
}
