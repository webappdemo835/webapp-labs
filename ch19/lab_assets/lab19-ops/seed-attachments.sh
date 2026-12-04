#!/usr/bin/env bash
# seed-attachments.sh API_DIR — สร้างไฟล์แนบตัวอย่าง 2 ไฟล์ (ข้อความ 1, ไบนารีสุ่ม 1) บนดิสก์ attachments_disk (local = storage/app/private) พร้อมแถวในตาราง attachments
# ผ่านโมเดลของแอปเอง (Attachment::create) ให้ task 1 และ 2 — ใช้เตรียมข้อมูลสำหรับซ้อมสำรอง/กู้คืนที่ต้องครอบคลุมไฟล์นอกฐาน; ไม่ใส่ข้อมูลส่วนบุคคล
set -eu
api=${1:?API_DIR}; cd "$api"
php artisan tinker --execute '
use Illuminate\Support\Facades\Storage;
use App\Models\Attachment;
$disk = config("filesystems.attachments_disk");
Attachment::query()->delete();
$files = [[1, "attachments/1/report.txt", "report.txt", "text/plain", "รายงานสรุป Lab 19 (ข้อมูลสังเคราะห์)\n"], [2, "attachments/2/data.bin", "data.bin", "application/octet-stream", random_bytes(20000)]];
foreach ($files as [$tid, $path, $name, $mime, $body]) {
    Storage::disk($disk)->put($path, $body);
    Attachment::create(["task_id" => $tid, "uploaded_by" => 1, "disk" => $disk, "path" => $path, "original_name" => $name, "mime_type" => $mime, "size" => strlen($body)]);
}
echo "สร้างไฟล์แนบ ".Attachment::count()." ไฟล์ บนดิสก์ $disk";' 2>&1 | tail -1
