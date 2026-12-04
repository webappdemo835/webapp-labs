# lab_final — เฉลยอ้างอิง Lab 17 (ไม่แจกนักศึกษา)

โค้ดครบหลังขั้น 13 (= `lab17-checkpoints/cp06`) + เครื่องมือผู้สอนใน `instructor/` ; `../lab_final_partA/` = สถานะจบส่วน A (= cp02)

## รัน (PowerShell บน Windows)
```
npm.cmd ci ; npm.cmd --prefix tools ci
npm.cmd start                                  # พอร์ต 3000 (หรือ $env:PORT='3100'; npm.cmd start)
npm.cmd run api-test:inclass                   # นักศึกษา: P1–P6 + N1–N4 (Student Lab Acceptance เท่านั้น)
npm.cmd --prefix tools run api-test            # ผู้สอน: collection ทั้งชุด P1–P6 + N1–N14 (ต้อง 22 requests / 77 assertions / 0 failed)
```
รีสตาร์ต server ก่อนรันซ้ำทุกครั้ง (ข้อมูลอยู่ในหน่วยความจำ)

## ชุดตรวจของผู้สอน (Reference Implementation Acceptance — ก่อนปล่อย)
| สคริปต์ | ตรวจอะไร | วิธีใช้ |
|---|---|---|
| `node instructor/check_compound.mjs URL` | คำขอผสมที่ผิดสองอย่าง 28 แบบ (ลำดับการตรวจ) | server เริ่มใหม่ |
| `node instructor/check_ratelimit.mjs URL` | R1: ครั้งที่ 4 = 429 + Retry-After | เริ่ม server ด้วย `RATE_LIMIT_MAX=3` |
| `node instructor/check_cors.mjs URL` | CORS 8 เคส | server เริ่มใหม่ |
| `node instructor/check_title.mjs URL` | กติกา title 19 กรณี | server เริ่มใหม่ |
| `node instructor/mutant.mjs no409` / `globalparser` | negative control: แก้ผิดเจตนา 1 จุด แล้วชุดตรวจต้องล้ม | ตั้ง `PORT` ก่อน แล้วรัน Newman / check_compound กับ server นั้น (สำเนาอยู่ใน `.mutant/` ลบทิ้งได้) |
| `npm.cmd test` | [เสริม] node:test 3 เทสต์ (พอร์ต 0, ปิด server ใน `after()`) | – |
| `instructor/laravel-compare/*.py` | เทียบคำขอเดียวกันกับ Laravel (51 คำขอ + 28 คำขอผสม) | ดูไฟล์ README ในโฟลเดอร์ (ต้องมี Laravel ที่ 8000) |

ความต่างที่ยอมรับ: 413 (body เกิน 10kb) เฉพาะ Express ; ข้อความอธิบายของ error ; ลำดับคีย์ JSON ; `links` เป็น URL เต็ม ; `meta.links` ของ Laravel
