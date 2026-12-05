@extends('errors.layout')
@section('code', (string) $exception->getStatusCode())
@section('heading', 'ทำรายการนี้ไม่ได้')
@section('detail', 'คำขอนี้ไม่ถูกต้องสำหรับหน้านี้')
