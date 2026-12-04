# ตรวจ 12-Factor ของโครงงาน

สถานะ: Pass = ทำครบตามหลักการ · Partial = ทำบางส่วน (ระบุส่วนที่ยังไม่ครบ) · N/A = ไม่เกี่ยวข้อง (ระบุเหตุผล) — ไม่มีคะแนนจากจำนวน Pass อย่างเดียว ดูที่เหตุผลและหลักฐานของแต่ละแถว
หลักฐาน = ไฟล์:บรรทัด หรือคำสั่งพร้อมผลรันจริงของโครงงานกลุ่ม (ไม่ใช้ phpunit.xml หรือ CI เป็นหลักฐานของ Config ของ production)

| # | ปัจจัย | สถานะ | เหตุผล | หลักฐาน |
|---|---|---|---|---|
| I | Codebase: โค้ดฐานเดียว หลาย deploy | | | |
| II | Dependencies: ประกาศและแยกชัด | | | |
| III | Config: เก็บใน environment | | | |
| IV | Backing services: เสียบเปลี่ยนได้ | | | |
| V | Build, release, run แยกกัน | | | |
| VI | Processes: stateless | | | |
| VII | Port binding | | | |
| VIII | Concurrency: ขยายด้วยจำนวนโปรเซส | | | |
| IX | Disposability: เริ่มเร็ว ดับได้อย่างปลอดภัย | | | |
| X | Dev/prod parity | | | |
| XI | Logs: สตรีมเหตุการณ์ | | | |
| XII | Admin processes | | | |

## ข้อสรุป
(ปัจจัยที่ทำให้ย้าย hosting ยากที่สุด 2 ข้อ พร้อมเหตุผล)
