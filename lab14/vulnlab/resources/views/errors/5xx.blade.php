@extends('errors.layout')
@section('code', (string) $exception->getStatusCode())
@section('heading', 'ทำรายการนี้ไม่ได้ตอนนี้')
@section('detail', 'เกิดข้อผิดพลาดภายในระบบ (รายละเอียดอยู่ใน storage/logs/laravel.log บนเครื่องนี้เท่านั้น)')
