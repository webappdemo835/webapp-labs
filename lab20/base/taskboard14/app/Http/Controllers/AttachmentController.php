<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttachmentRequest;
use App\Jobs\GenerateThumbnail;
use App\Models\Attachment;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * ไฟล์แนบของงาน — ไฟล์อยู่นอก public/ ส่งให้ผู้ใช้ผ่าน route ที่ตรวจ Policy เท่านั้น
 */
class AttachmentController extends Controller
{
    /** ดิสก์ที่ใช้เก็บไฟล์แนบได้ (ต้องเป็นที่เก็บส่วนตัว ไม่มี URL สาธารณะ) */
    private const PRIVATE_DISKS = ['local', 's3'];

    public function store(StoreAttachmentRequest $request, Task $task): RedirectResponse
    {
        $file = $request->file('file');
        $disk = config('filesystems.attachments_disk');
        // ไฟล์แนบเป็นข้อมูลส่วนตัว: รับเฉพาะดิสก์ในรายการที่อนุญาต (local = storage/app/private, s3 = bucket ส่วนตัว)
        // รายการนี้ตรวจได้แค่ชื่อดิสก์ ผู้ดูแลต้องตรวจเองว่า root ของ local อยู่นอก public/ และ bucket ไม่มี policy เปิดอ่านสาธารณะ
        if (! in_array($disk, self::PRIVATE_DISKS, true)) {
            throw new RuntimeException("ATTACHMENTS_DISK={$disk} ไม่อยู่ในรายการดิสก์ส่วนตัว ใช้เก็บไฟล์แนบไม่ได้");
        }
        $mime = (string) $file->getMimeType(); // ชนิดจากเนื้อไฟล์ (fileinfo)
        $isImage = str_starts_with($mime, 'image/');

        // 1) เก็บต้นฉบับก่อน: ชื่อสุ่มใต้ attachments/{task_id}/ (ไม่ใช้ชื่อที่ผู้ใช้ส่งมา)
        try {
            $path = $file->store("attachments/{$task->id}", $disk);
        } catch (Throwable $e) {
            report($e);
            $path = false;
        }
        if ($path === false) {
            return back()->withErrors(['file' => 'บันทึกไฟล์ไม่สำเร็จ']);
        }

        // 2) สร้างแถว (ถ้าสร้างแถวไม่ได้ ลบไฟล์ที่เพิ่งเก็บ)
        try {
            $attachment = $task->attachments()->create([
                'uploaded_by' => $request->user()->id,
                'disk' => $disk,
                'path' => $path,
                'thumbnail_status' => $isImage ? 'pending' : 'none',
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $mime,
                'size' => $file->getSize(),
            ]);
        } catch (Throwable $e) {
            $this->discardFile($disk, $path); // ไม่ให้เหลือไฟล์กำพร้า (ลบไม่ได้ = จด disk/path ลง log)
            throw $e;                         // ส่งข้อผิดพลาดต้นเหตุต่อ
        }

        // 3) งานหนัก (ย่อรูป) ส่งเข้าคิว — ส่งแถว attachments ไม่ใช่ไฟล์ที่อัปโหลด
        //    ต้นฉบับและแถวบันทึกแล้ว: ส่งเข้าคิวไม่ได้ (เช่น Redis ล่ม) ไม่ทำให้คำขอล้ม แต่ตั้ง failed ไม่ให้ค้าง pending
        $message = "แนบไฟล์ \"{$attachment->original_name}\" แล้ว";
        if ($isImage) {
            try {
                GenerateThumbnail::dispatch($attachment)->afterCommit();
            } catch (Throwable $e) {
                report($e);
                $attachment->update(['thumbnail_status' => 'failed']);
                $message .= ' แต่ทำภาพย่อไม่ได้';
            }
        }

        return redirect()->route('tasks.show', $task)->with('status', $message);
    }

    /** ลบไฟล์ที่เพิ่งเก็บเมื่อสร้างแถวไม่สำเร็จ — ไม่โยนต่อ เพื่อไม่บังข้อผิดพลาดต้นเหตุ */
    private function discardFile(string $disk, string $path): void
    {
        try {
            $deleted = Storage::disk($disk)->delete($path);
        } catch (Throwable $e) {
            report($e);
            $deleted = false;
        }
        if (! $deleted) {
            report(new RuntimeException("ไฟล์กำพร้า {$disk}: {$path}")); // ลบไม่ได้ จด disk/path ไว้ตามลบ
        }
    }

    public function download(Attachment $attachment): StreamedResponse
    {
        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    public function thumbnail(Attachment $attachment): StreamedResponse
    {
        abort_unless($attachment->thumbnail_status === 'ready', 404);

        return Storage::disk($attachment->disk)->response($attachment->thumbnail_path);
    }

    public function destroy(Attachment $attachment): RedirectResponse
    {
        $task = $attachment->task;
        $disk = $attachment->disk;
        $paths = $attachment->storedPaths();

        // ลบแถวก่อน แล้วจึงลบไฟล์หลัง commit — ลบไฟล์ไม่สำเร็จเป็นแค่ไฟล์กำพร้า (report ไว้)
        $attachment->delete();
        DB::afterCommit(function () use ($disk, $paths) {
            try {
                if (! Storage::disk($disk)->delete($paths)) {
                    report(new RuntimeException("ลบไฟล์ไม่สำเร็จ (ไฟล์กำพร้า) ดิสก์ {$disk}: ".implode(', ', $paths)));
                }
            } catch (Throwable $e) {
                report($e);
            }
        });

        return redirect()->route('tasks.show', $task)->with('status', 'ลบไฟล์แนบแล้ว');
    }
}
