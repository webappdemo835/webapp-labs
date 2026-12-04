<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * แจ้งเตือนของผู้ใช้ที่ login (ช่องทาง database ของ Laravel Notifications)
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->latest()->limit(20)->get();

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        // ค้นในแจ้งเตือนของตัวเองเท่านั้น — id ของคนอื่นได้ 404
        $request->user()->notifications()->findOrFail($id)->markAsRead();

        return back()->with('status', 'ทำเครื่องหมายว่าอ่านแล้ว');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'อ่านแจ้งเตือนทั้งหมดแล้ว');
    }
}
