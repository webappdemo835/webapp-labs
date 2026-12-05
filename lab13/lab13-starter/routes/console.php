<?php

use Illuminate\Support\Facades\Schedule;

// ทุกวันเวลา 08:00 ตามเวลาไทย (config/app.php ยังเป็น UTC) และไม่รันซ้อนกันถ้ารอบก่อนยังไม่จบ
Schedule::command('tasks:remind-due')
    ->dailyAt('08:00')
    ->timezone('Asia/Bangkok')
    ->withoutOverlapping();
