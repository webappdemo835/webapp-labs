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

    /** ออก token: ability ตามที่เลือก + วันหมดอายุ แล้วแสดง plainTextToken ครั้งเดียวผ่าน flash */
    public function store(StoreTokenRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $token = $request->user()->createToken(
            $data['name'],
            array_values($data['abilities']),
            now()->addDays((int) $data['expires_in_days']),
        );

        return redirect()->route('settings.tokens.index')
            ->with('plainTextToken', $token->plainTextToken)
            ->with('status', 'สร้าง token "'.$data['name'].'" แล้ว — คัดลอกเก็บไว้ตอนนี้ หน้านี้จะไม่แสดงอีก');
    }

    /** เพิกถอน: หาเฉพาะใน token ของผู้ใช้คนนี้ — token ของคนอื่นได้ 404 (ไม่บอกว่ามีอยู่) */
    public function destroy(Request $request, string $token): RedirectResponse
    {
        $record = $request->user()->tokens()->findOrFail($token);
        $record->delete();

        return redirect()->route('settings.tokens.index')->with('status', 'เพิกถอน token "'.$record->name.'" แล้ว');
    }
}
