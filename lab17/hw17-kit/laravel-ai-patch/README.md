# laravel-ai-patch — ส่วนเชื่อม AI ของ taskboard (Laravel → ai-service)

ฐานที่ต้องมี: taskboard14 `lab_final` ที่ติดตั้งแพตช์ Sanctum SPA ของบท 16 แล้ว (ตัวติดตั้งตรวจฐานด้วย sha256 ถ้าไม่ตรงจะหยุดและไม่แตะไฟล์ใด)

## ติดตั้ง ตรวจ ถอน
PowerShell หรือ cmd (Windows, php จาก Herd ใน PATH) — ไม่ต้องแอดมิน ไม่แก้ execution policy:

    php patch.php install  C:\path\to\taskboard14
    php patch.php verify   C:\path\to\taskboard14
    php patch.php rollback C:\path\to\taskboard14

WSL/Linux: คำสั่งเดียวกัน (`php84 patch.php install ~/taskboard14`). ถ้า PowerShell บล็อก `install.ps1` ที่ดาวน์โหลดมา ให้ใช้ `install.cmd` (คำสั่งเทียบเท่า) หรือคำสั่ง `php patch.php ...` ข้างบน

ตัวติดตั้งเป็นธุรกรรม: จดทุกการกระทำลง `.ch17-patch/journal.json` ก่อนทำ ล้มกลางทาง = กู้คืนเอง; `rollback` คืนไฟล์ที่ทับและลบไฟล์ที่เพิ่ม

## สิ่งที่แพตช์ทำ
- เพิ่ม `app/Services/AiSuggestionClient.php` (เรียก ai-service: `connectTimeout(1)`, `timeout(3)`, retry ตามตารางตัดสินในไฟล์, `withoutRedirecting()`), `UpstreamSuggestion.php` (ตัวตรวจคำตอบเข้ม), `OpenAICompatProvider.php` ([เสริม]), `AiSuggestionController.php`
- ทับ `config/services.php` (เพิ่ม `services.ai.*`), `routes/api.php` (เพิ่ม `POST /api/v1/ai/suggestions`), `public/docs/openapi.yaml` (2.1.0 — เพิ่มอย่างเดียว)
- ตั้ง `.env`: `AI_SERVICE_URL=http://127.0.0.1:8100`, `AI_SERVICE_KEY=` (ว่าง — ใส่คีย์ของคุณเอง ห้าม commit), `AI_PROVIDER=tinynb`
- เพิ่มเทสต์ตัวอย่าง 5 เคส `tests/Feature/Ai/AiSuggestionSampleTest.php`

## หลังติดตั้ง
1. ตั้ง `AI_SERVICE_KEY` ใน `.env` ให้ตรงกับคีย์ที่ ai-service อ่าน (สร้างด้วย `python -c "import secrets;print(secrets.token_urlsafe(32))"`)
2. `php artisan config:clear` แล้ว `php artisan test tests/Feature/Ai`
3. integration จริง (ทีละโหมดป่วนของ ai-service): `node integration/ai-integration.mjs chaos <ชื่อโหมด>`; ตรวจ redirect ด้วย `integration/redirect-fixture.mjs`
