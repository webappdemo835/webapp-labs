<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * header ความปลอดภัยบนทุกเส้นทางที่ Laravel ตอบ (หน้าเว็บ, API ทั้ง 401, /api-docs, redirect)
 * ไฟล์ static ใต้ public/ (เช่น /docs/swagger-ui-bundle.js) ไม่ผ่าน Laravel จึงทดสอบที่นี่ไม่ได้ — ดูผล curl ในบันทึกการรัน
 */
#[Group('security')]
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private const CSP = "default-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'";

    public static function laravelRoutes(): array
    {
        return [
            'หน้า /login' => ['/login', 200],
            'API ไม่ส่ง token (401)' => ['/api/v1/tasks', 401],
            'health /up' => ['/up', 200],
            'redirect /docs/index.html' => ['/docs/index.html', 301],
        ];
    }

    #[DataProvider('laravelRoutes')]
    public function test_route_has_security_headers(string $uri, int $status): void
    {
        $this->get($uri, ['Accept' => 'application/json'])
            ->assertStatus($status)
            ->assertHeader('Content-Security-Policy', self::CSP)
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_api_docs_has_its_own_csp_and_same_other_headers(): void
    {
        $this->get('/api-docs')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertSee('/docs/swagger-ui-bundle.js', false)
            ->assertHeader('Content-Security-Policy', "default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'self'; frame-ancestors 'none'")
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_static_docs_entry_redirects_to_api_docs(): void
    {
        $this->get('/docs/index.html')->assertStatus(301)->assertRedirect('/api-docs');
        $this->assertFileDoesNotExist(public_path('docs/index.html'));
    }

    public function test_views_have_no_inline_script_or_style_blocked_by_csp(): void
    {
        $offenders = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if ($file->isFile() && preg_match('/style="|<script>|<script(?![^>]*\ssrc=)[^>]*>|\son[a-z]+="/i', file_get_contents($file->getPathname()))) {
                $offenders[] = str_replace(resource_path(), '', $file->getPathname());
            }
        }
        $this->assertSame([], $offenders, 'inline style/script/event handler จะถูก CSP default-src \'self\' บล็อก');
    }
}
