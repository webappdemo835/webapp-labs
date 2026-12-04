# webapp-labs — ชุดเริ่มต้นของ Lab 18, 19, 20 (วิชาการพัฒนาเว็บแอปพลิเคชัน)

repo นี้เป็น **template** ที่รวมไฟล์เริ่มต้น สคริปต์ และจุดตรวจ (checkpoint) ของ Lab 18–20 ไว้ให้ทำตามสไลด์ใน GitHub Codespaces

## วิธีใช้
1. กด **Use this template → Create a new repository** แล้วเลือก **Private** (งานของตัวเองไม่ควรเปิดสาธารณะ)
2. ใน repo ใหม่ของตัวเอง กด **Code → Codespaces → New with options**
3. ที่ช่อง *Dev container configuration* เลือก `lab18`, `lab19` หรือ `lab20` ตาม Lab ที่ทำ (หนึ่ง codespace ต่อหนึ่ง Lab, เครื่อง 2-core พอ)
4. รอ postCreate เสร็จ (ดู `~/postcreate.log`) แล้วทำตามสไลด์ของ Lab นั้นทีละขั้น

## โฟลเดอร์
| โฟลเดอร์ | เนื้อหา |
|---|---|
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
