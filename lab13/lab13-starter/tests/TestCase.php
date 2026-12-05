<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * คลาสแม่ของเทสต์ทุกตัว + ด่านกันลบฐานผิด (อ่าน ไม่ต้องแก้)
 * RefreshDatabase สั่ง migrate:fresh = ลบทุกตารางของฐานที่ต่ออยู่ → ก่อน trait ฐานข้อมูลตัวใดทำงาน
 * ต้องแน่ใจว่าต่ออยู่กับฐานทดสอบ taskboard13_test ด้วย role taskboard13_test_app เท่านั้น
 * (ชั้นที่ 1 คือสิทธิ์ของ PostgreSQL: role ของเทสต์ไม่มี CONNECT บนฐานของแอป; ไฟล์นี้คือชั้นที่ 2)
 */
abstract class TestCase extends BaseTestCase
{
    /** ฐานและ role เดียวที่อนุญาตให้เทสต์ใช้ (ตรงตัว ไม่ใช่แค่ลงท้าย _test) */
    private const ALLOWED_DB = 'taskboard13_test';

    private const ALLOWED_ROLE = 'taskboard13_test_app';

    private const ALLOWED_HOSTS = ['127.0.0.1'];

    /** trait ฐานข้อมูลที่ต้องผ่านด่านก่อน */
    private const DATABASE_TRAITS = [
        RefreshDatabase::class,
        DatabaseMigrations::class,
        DatabaseTruncation::class,
        DatabaseTransactions::class,
    ];

    /** Laravel เรียกเมธอดนี้ก่อนตั้งค่า trait ของเทสต์ → ด่านทำงานก่อน migrate:fresh ทุกครั้ง */
    protected function setUpTraits()
    {
        if (array_intersect(self::DATABASE_TRAITS, class_uses_recursive(static::class)) !== []) {
            $this->assertSafeTestDatabase();
        }

        return parent::setUpTraits();
    }

    /** ตรวจ 7 อย่างตามลำดับ ผิดข้อใดโยน RuntimeException ก่อนมีคำสั่ง SQL ที่ลบข้อมูล */
    private function assertSafeTestDatabase(): void
    {
        $name = config('database.default');
        $cfg = config("database.connections.$name");
        $stop = fn (string $why) => throw new RuntimeException("หยุดก่อน migrate: $why");

        if (! $this->app->environment('testing')) {
            $stop('APP_ENV='.$this->app->environment().' (ต้องเป็น testing)');
        }
        if ($this->app->configurationIsCached()) {
            $stop('config ถูก cache ไว้ — รัน php artisan config:clear ก่อน');
        }
        if ($name !== 'pgsql') {
            $stop("connection=$name (ต้องเป็น pgsql)");
        }
        if (! in_array($cfg['host'] ?? '', self::ALLOWED_HOSTS, true)) {
            $stop('host='.($cfg['host'] ?? '?').' (อนุญาตเฉพาะ '.implode(', ', self::ALLOWED_HOSTS).')');
        }
        if (($cfg['database'] ?? '') !== self::ALLOWED_DB) {
            $stop('database='.($cfg['database'] ?? '?').' (อนุญาตเฉพาะ '.self::ALLOWED_DB.')');
        }

        // ถามฐานที่ต่อจริง ไม่เชื่อค่าใน config อย่างเดียว
        $row = DB::selectOne('select current_database() as db, current_user as usr, (select rolsuper from pg_roles where rolname = current_user) as su');
        if ($row->db !== self::ALLOWED_DB || $row->usr !== self::ALLOWED_ROLE || $row->su) {
            $stop("ต่อจริงได้ db={$row->db} user={$row->usr} superuser=".var_export($row->su, true));
        }
    }
}
