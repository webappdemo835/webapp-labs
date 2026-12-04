<?php

namespace Tests\Support;

use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * จำลองการยืนยันตัวตนของ API ในเทสต์ด้วย Sanctum::actingAs($user, $abilities)
 * - ใช้กับเทสต์ที่พิสูจน์ "สิทธิ์" (ability ของ token + Policy) — ไม่ผ่านตัวตรวจ token จริง
 *   เทสต์วงจรชีวิต token (ออก/หมดอายุ/เพิกถอน) ต้องใช้ token จริงจาก createToken() + withToken() แทน (TokenLifecycleTest)
 * - ก่อน Lab ขั้น 5a (User ยังไม่มี trait HasApiTokens) Sanctum::actingAs ใช้ไม่ได้ → ตั้งผู้ใช้ให้ guard sanctum ตรง ๆ โดยไม่เปลี่ยน guard หลัก
 *   (ability ยังไม่มีผล) เพื่อให้เทสต์ตกด้วย 401 ของเซิร์ฟเวอร์ที่ยังเป็น Basic ไม่ใช่ error ของเทสต์
 */
trait ActsAsApiUser
{
    /** @param  list<string>  $abilities */
    protected function asApiUser(User $user, array $abilities = ['tasks:read', 'tasks:write']): static
    {
        if (method_exists($user, 'withAccessToken')) {
            Sanctum::actingAs($user, $abilities);
        } else {
            $this->app['auth']->guard('sanctum')->setUser($user); // ไม่เปลี่ยน guard หลัก: middleware Basic ยังตรวจ guard web ตามเดิม
        }

        return $this;
    }
}
