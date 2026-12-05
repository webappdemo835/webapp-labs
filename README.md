# webapp-labs — ชุดเริ่มต้นของ Lab 13–20 (วิชาการพัฒนาเว็บแอปพลิเคชัน)

repo นี้เป็น **template** ที่รวมไฟล์เริ่มต้น สคริปต์ และชุดการบ้านของ Lab 13–17 (ทำบน Windows) และไฟล์เริ่มต้น สคริปต์ และจุดตรวจ (checkpoint) ของ Lab 18–20 (ทำใน GitHub Codespaces)

## Lab 13–17 (Windows): ดาวน์โหลดโฟลเดอร์ของบทที่ทำ
บทที่ 13–17 ทำบน Windows ไม่ต้องใช้ Codespaces เลือกวิธีใดวิธีหนึ่ง:
- กด **Code → Download ZIP** แล้วแตกไฟล์ นำเฉพาะโฟลเดอร์ `lab13/` … `lab17/` ของบทนั้นไปวางตามสไลด์ (เช่น `lab13/lab13-starter` ไปไว้ที่ `my-web\taskboard13`)
- หรือ `git clone https://github.com/webappdemo835/webapp-labs.git` แล้วคัดลอกโฟลเดอร์ที่ต้องใช้ออกไป (ไม่ทำงานในโฟลเดอร์ที่ clone มา)

รหัสผ่านฐานข้อมูลใน Lab คือรหัสสาธิต ห้ามใช้ซ้ำกับระบบจริง

## Lab 18–20 (Codespaces)

## วิธีใช้ (Lab 18–20)
1. กด **Use this template → Create a new repository** แล้วเลือก **Private** (งานของตัวเองไม่ควรเปิดสาธารณะ)
2. ใน repo ใหม่ของตัวเอง กด **Code → Codespaces → New with options**
3. ที่ช่อง *Dev container configuration* เลือก `lab18`, `lab19` หรือ `lab20` ตาม Lab ที่ทำ (หนึ่ง codespace ต่อหนึ่ง Lab, เครื่อง 2-core พอ)
4. รอ postCreate เสร็จ (ดู `~/postcreate.log`) แล้วทำตามสไลด์ของ Lab นั้นทีละขั้น

## ทำบน Ubuntu ใน WSL ของโน้ตบุ๊กตนเอง
ใช้ repo ของตัวเองที่สร้างจากแม่แบบเดียวกัน: `git clone https://github.com/<บัญชีของตน>/webapp-lab.git ~/webapp-lab` แล้วทำงานใน `~/webapp-lab/lab18` ติดตั้งเครื่องมือและ PostgreSQL ใน Ubuntu ด้วยสคริปต์ใน `lab18/lab18-starter/setup/` ตามสไลด์ (ไม่ใช้ PostgreSQL ฝั่ง Windows)

## โฟลเดอร์
| โฟลเดอร์ | เนื้อหา |
|---|---|
| `lab13/` | `lab13-starter` (Lab 13 ทดสอบ API), `hw13-kit` (ชุดเสริมการบ้าน 13) |
| `lab14/` | `lab14-starter`, `vulnlab` (แอปจำลองช่องโหว่), `hw14-kit` |
| `lab15/` | `lab15-starter`, `lab15-optional`, `hw15-starter` (React และ TypeScript) |
| `lab16/` | `lab16-starter`, `lab16-checkpoints` (จุดตรวจขั้น 14–23), `lab16-laravel-patch`, `hw16-starter`, `hw16-kit` |
| `lab17/` | `lab17-starter` (Node), `lab17-checkpoints` (cp01–cp06), `hw17-kit` (ai-service, Postman, แพตช์ Laravel) |
| `lab18/` | Docker, nginx, deploy: ชุดเริ่มต้น (`lab18-starter`), จุดตรวจ, สคริปต์ติดตั้ง |
| `lab19/` | งานปฏิบัติการ (ops), การตรวจโค้ดด้วย AI, จุดตรวจ |
| `lab20/` | แอป TaskBoard (`base/`), Realtime/PWA (`lab20-starter`), จุดตรวจ |
| `.devcontainer/` | การตั้งค่า Codespaces ของแต่ละ Lab |

## โควตา Codespaces
บัญชี GitHub ฟรีมีชั่วโมงใช้งานต่อเดือนจำกัด ดูรายละเอียดและวิธีหยุด/ลบ codespace ที่ไม่ใช้ได้ที่
[About billing for GitHub Codespaces](https://docs.github.com/en/billing/managing-billing-for-your-products/managing-billing-for-github-codespaces/about-billing-for-github-codespaces)
— หยุด codespace ทุกครั้งเมื่อเลิกทำงาน

## ความลับและรหัสผ่าน
ห้ามใส่ความลับจริงใน repo; รหัส `taskboard-demo-2026` เป็นรหัสสาธิตสาธารณะ ค่าใน `.env.example` เป็นค่าตัวอย่างเท่านั้น

## สัญญาอนุญาต
ไฟล์ที่ผู้สอนเขียน: สงวนสิทธิ์ทั้งหมด อนุญาตให้ใช้เพื่อการเรียนในรายวิชานี้เท่านั้น ส่วนประกอบของบุคคลที่สาม (Laravel, Swagger UI ฯลฯ) อยู่ภายใต้สัญญาอนุญาตของตนเอง
