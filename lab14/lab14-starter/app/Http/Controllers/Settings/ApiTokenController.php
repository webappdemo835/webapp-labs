<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreTokenRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * หน้า "API Token ของฉัน" (/settings/tokens) — ต้องล็อกอินแบบเซสชัน (รวมผู้ที่ล็อกอินด้วย Google)
 * ฐานข้อมูลเก็บแค่ hash SHA-256 ของ token; ตัว token จริงแสดงให้ผู้ใช้เห็นครั้งเดียวหลังสร้าง
 */
class ApiTokenController extends Controller
{
    /** รายการ token ของผู้ใช้คนนี้: ชื่อ ability ใช้ล่าสุด หมดอายุ */
    public function index(Request $request): View
    {
        return view('settings.tokens', [
            'tokens' => $request->user()->tokens()->latest('id')->get(),
            'abilities' => StoreTokenRequest::ABILITIES,
            'expiryDays' => StoreTokenRequest::EXPIRY_DAYS,
        ]);
    }

    /**
     * ===== Lab 14 ขั้น 6: เขียนเมธอดนี้ =====
     * ข้อมูลที่ผ่านการตรวจแล้ว: $data = $request->validated(); → name, abilities (อาร์เรย์), expires_in_days (1/7/30)
     * ออก token ด้วย $request->user()->createToken(ชื่อ, ability, วันหมดอายุ = now()->addDays(...))
     * แล้ว redirect กลับ route('settings.tokens.index') พร้อม ->with('plainTextToken', ...) เพื่อแสดงครั้งเดียว
     */
    public function store(StoreTokenRequest $request): RedirectResponse
    {
        return redirect()->route('settings.tokens.index');
    }

    /** เพิกถอน: หาเฉพาะใน token ของผู้ใช้คนนี้ — token ของคนอื่นได้ 404 (ไม่บอกว่ามีอยู่) */
    public function destroy(Request $request, string $token): RedirectResponse
    {
        $record = $request->user()->tokens()->findOrFail($token);
        $record->delete();

        return redirect()->route('settings.tokens.index')->with('status', 'เพิกถอน token "'.$record->name.'" แล้ว');
    }
}
