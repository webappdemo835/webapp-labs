<?php

/**
 * ข้อมูลตั้งต้นชุดเดียวกับฐานข้อมูลของวิชา (taskdb): ผู้ใช้ 5 / โปรเจกต์ 3 / งาน 10 / แท็ก 4 / task_tags 8
 * อ้างถึงกันด้วยคีย์ธรรมชาติ (อีเมล ชื่อโปรเจกต์ ชื่อแท็ก) ไม่ใส่ id เอง
 * รหัสผ่านสาธิตของห้องเรียน (ค่าสาธารณะ ใช้บนเครื่องตัวเองเท่านั้น)
 */
return [
    'demo_password' => 'taskboard-demo-2026',

    'users' => [
        ['name' => 'สมชาย', 'email' => 'somchai@example.com', 'role' => 'admin'],
        ['name' => 'สมหญิง', 'email' => 'somying@example.com', 'role' => 'member'],
        ['name' => 'สมศักดิ์', 'email' => 'somsak@example.com', 'role' => 'member'],
        ['name' => 'สมศรี', 'email' => 'somsri@example.com', 'role' => 'guest'],
        ['name' => 'สมปอง', 'email' => 'sompong@example.com', 'role' => 'member'],
    ],

    'projects' => [
        ['name' => 'เว็บร้านของสมชาย', 'owner' => 'somchai@example.com'],
        ['name' => 'ระบบลงทะเบียนอบรม', 'owner' => 'somying@example.com'],
        ['name' => 'คู่มือทีม', 'owner' => 'somchai@example.com'],
    ],

    'tags' => ['ด่วน', 'หน้าบ้าน', 'ฐานข้อมูล', 'ไม่ใช้แล้ว'],

    'tasks' => [
        ['project' => 'เว็บร้านของสมชาย', 'title' => 'ออกแบบหน้าแรก', 'status' => 'done', 'assignee' => 'somying@example.com', 'due_date' => '2026-11-20', 'tags' => ['หน้าบ้าน']],
        ['project' => 'เว็บร้านของสมชาย', 'title' => 'ทำฟอร์มสั่งซื้อ', 'status' => 'doing', 'assignee' => 'somsak@example.com', 'due_date' => '2026-12-05', 'tags' => ['ด่วน', 'หน้าบ้าน']],
        ['project' => 'เว็บร้านของสมชาย', 'title' => 'เชื่อมฐานข้อมูลสินค้า', 'status' => 'todo', 'assignee' => 'somsak@example.com', 'due_date' => '2026-12-12', 'tags' => ['ฐานข้อมูล']],
        ['project' => 'เว็บร้านของสมชาย', 'title' => 'เขียนหน้าติดต่อเรา', 'status' => 'todo', 'assignee' => null, 'due_date' => null, 'tags' => []],
        ['project' => 'เว็บร้านของสมชาย', 'title' => 'ทดสอบบนมือถือ', 'status' => 'todo', 'assignee' => 'somying@example.com', 'due_date' => '2026-12-15', 'tags' => ['หน้าบ้าน']],
        ['project' => 'เว็บร้านของสมชาย', 'title' => 'ตั้งค่าโดเมน', 'status' => 'done', 'assignee' => 'somchai@example.com', 'due_date' => '2026-11-18', 'tags' => []],
        ['project' => 'ระบบลงทะเบียนอบรม', 'title' => 'ร่างความต้องการ', 'status' => 'done', 'assignee' => 'somying@example.com', 'due_date' => '2026-11-10', 'tags' => []],
        ['project' => 'ระบบลงทะเบียนอบรม', 'title' => 'ออกแบบฐานข้อมูล', 'status' => 'doing', 'assignee' => 'somchai@example.com', 'due_date' => '2026-11-28', 'tags' => ['ด่วน', 'ฐานข้อมูล']],
        ['project' => 'ระบบลงทะเบียนอบรม', 'title' => 'ทำหน้าสมัครอบรม', 'status' => 'todo', 'assignee' => 'somsak@example.com', 'due_date' => '2026-12-10', 'tags' => []],
        ['project' => 'ระบบลงทะเบียนอบรม', 'title' => 'ส่งอีเมลยืนยัน', 'status' => 'todo', 'assignee' => 'somchai@example.com', 'due_date' => null, 'tags' => ['ด่วน']],
    ],
];
