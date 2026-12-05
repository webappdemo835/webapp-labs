<?php

namespace Tests\Feature;

use App\Support\SafeSqlError;
use Illuminate\Database\QueryException;
use PDOException;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** ข้อความ error ของ SQL ที่แอปแสดง: มี SQLSTATE + ข้อความสั้น แต่ไม่มีค่าการเชื่อมต่อ อีเมล hash หรือพาธ */
#[Group('safety')]
class SqlErrorMessageTest extends TestCase
{
    private function queryException(string $state, string $pgMessage): QueryException
    {
        $pdo = new PDOException('SQLSTATE['.$state.']: '.$pgMessage);
        $pdo->errorInfo = [$state, 7, $pgMessage];

        return new QueryException('pgsql', "select * from tasks where title ilike '%x%'", [], $pdo);
    }

    public function test_message_keeps_sqlstate_and_first_line_only(): void
    {
        $text = SafeSqlError::describe($this->queryException('42601',
            "ERROR:  unterminated quoted string at or near \"'%' ORDER BY id\"\nLINE 1: SELECT id, title, status FROM tasks WHERE title ILIKE '%O'Brien%' ORDER BY id"));

        $this->assertSame('SQLSTATE[42601] unterminated quoted string at or near "\'%\' ORDER BY id"', $text);
    }

    public function test_message_hides_connection_values_emails_hashes_and_paths(): void
    {
        $role = (string) config('database.connections.pgsql.username');
        $text = SafeSqlError::describe($this->queryException('22P02',
            "ERROR:  invalid input syntax: \"$role\" somchai@example.com \$2y\$12\$abcdefghijklmnopqrstuvABCDEFGHIJKLMNOPQRSTUVWXYZ01234 /var/www/app/.env C:\\webapp\\.env"));

        $this->assertStringStartsWith('SQLSTATE[22P02] invalid input syntax:', $text);
        foreach ([$role, 'somchai@example.com', '$2y$12$', '/var/www', 'C:\\webapp'] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }
}
