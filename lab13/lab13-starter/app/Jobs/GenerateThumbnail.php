<?php

namespace App\Jobs;

use App\Models\Attachment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * ทำภาพย่อ 400 × 400 WebP ของไฟล์รูปที่เก็บแล้ว (ทำใน worker ไม่ทำในคำขออัปโหลด)
 * thumbnail_status: pending → ready (สำเร็จ) / failed (ล้มครบจำนวนครั้ง)
 */
class GenerateThumbnail implements ShouldQueue
{
    use Queueable;

    /** แถวถูกลบก่อน worker ทำงาน → ทิ้ง job เงียบ ๆ */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Attachment $attachment) {}

    public function handle(): void
    {
        $a = $this->attachment;

        // อ่านต้นฉบับจากดิสก์ของแถวนี้ → หมุนตาม EXIF → ตัดให้เต็ม 400 × 400 → WebP → เก็บ
        // ชื่อภาพย่อกำหนดจาก id ของแถว (ไม่สุ่ม): ทำซ้ำกี่ครั้งก็เขียนทับไฟล์เดิม ไม่เกิดภาพย่อกำพร้าหลายไฟล์
        $thumbPath = Image::fromStorage($a->path, disk: $a->disk)
            ->orient()
            ->cover(400, 400)
            ->toWebp()
            ->quality(80)
            ->storeAs("attachments/{$a->task_id}/thumbs", "{$a->id}.webp", $a->disk);

        if ($thumbPath === false) {
            throw new RuntimeException("บันทึกภาพย่อไม่สำเร็จ: {$a->path}");
        }

        $updated = Attachment::whereKey($a->id)
            ->update(['thumbnail_path' => $thumbPath, 'thumbnail_status' => 'ready']);

        if ($updated === 0) {
            $this->discardThumbnail($a->disk, $thumbPath); // แถวถูกลบระหว่างทำ → ไม่ทิ้งไฟล์กำพร้า
        }
    }

    /** เรียกเมื่อล้มครบจำนวนครั้งที่ worker อนุญาต (--tries) */
    public function failed(?Throwable $exception): void
    {
        $a = $this->attachment;
        // Job เดิมอาจถูกทำซ้อน 2 worker (เกิน retry_after): ถ้าอีกตัวทำสำเร็จแล้ว (ready) อย่าเขียนทับและอย่าลบภาพย่อ
        $updated = Attachment::whereKey($a->id)
            ->where('thumbnail_status', '!=', 'ready')
            ->update(['thumbnail_status' => 'failed']);
        if ($updated > 0) {
            // ถ้าครั้งใดเขียนภาพย่อแล้วแต่บันทึกแถวไม่สำเร็จ ไฟล์ชื่อนี้อาจค้างอยู่ → ลบทิ้ง
            $this->discardThumbnail($a->disk, "attachments/{$a->task_id}/thumbs/{$a->id}.webp");
        }
    }

    /** ลบภาพย่อที่ไม่มีแถวใดใช้ — ลบไม่ได้ให้จด disk/path ลง log (ไม่โยนต่อ) */
    private function discardThumbnail(string $disk, string $path): void
    {
        try {
            $s = Storage::disk($disk);
            if (! $s->exists($path) || $s->delete($path)) {
                return; // ไม่มีไฟล์ หรือลบสำเร็จ
            }
        } catch (Throwable $e) {
            report($e);
        }
        report(new RuntimeException("ภาพย่อกำพร้า {$disk}: {$path}"));
    }
}
