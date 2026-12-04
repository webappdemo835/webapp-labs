# lab18-checkpoints — จุดตรวจ (ใช้เมื่อขั้นก่อนหน้าพัง)

| จุด | ใช้เมื่อ | สคริปต์ | ผลที่ได้ |
|---|---|---|---|
| cp-A6 | deploy Laravel (A6) ไม่ผ่าน | `cp-A6/make-cp-A6.sh` แล้ว `verify-cp-A6.sh` | แอปแตกแพ็กเกจ, .env, ฐาน/role, migrate พร้อมทำ A7 |
| cp-A10 | หน้าบ้าน + API origin เดียว (A10) ไม่ผ่าน | `cp-A10/apply-cp-A10.sh` แล้ว `verify-cp-A10.sh` | nginx stage a10 + .env คอลัมน์ A, ล็อกอิน/CRUD ผ่าน 8080 |
| cp-B6 | Dockerfile/compose (B2, B4) ติด | `cp-B6/apply-cp-B6.sh <โฟลเดอร์ docker ของตน>` | วาง Dockerfile + compose.yaml เฉลยทับในโฟลเดอร์ที่ prepare-docker.sh สร้าง |

ตัวแปร: `LAB18_DIR` (ค่าเริ่มต้น `~/lab18`), `PSQL_ADMIN` สำหรับ cp-A6 (คำสั่ง psql ที่ผู้สอนให้). ไม่แจกรหัสผ่าน; สคริปต์สร้างให้แบบสุ่ม
