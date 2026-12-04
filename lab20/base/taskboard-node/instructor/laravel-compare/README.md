# เทียบ Laravel กับ Express (ผู้สอน — ก่อนปล่อย)
ต้องมี Laravel taskboard14 + แพตช์ Sanctum SPA ทำงานอยู่ (`LV_PORT`, ค่าเริ่มต้น 8000) และ Express (`EX_PORT`, ค่าเริ่มต้น 3000) ; token ของ Laravel อยู่ในไฟล์ `LV_TOKENS` (บรรทัด `adm=… mem=… mem3=… gst=… ro=…`) ; token ของ Express อ่านจาก `../../data/tokens.json`
รีเซ็ตข้อมูลทั้งสองฝั่งก่อนรันแต่ละสคริปต์ (Laravel: `composer reset-db` หรือ truncate + seed ; Express: รีสตาร์ต)
- `python3 diff51.py` — 51 คำขอ (ต้องเหมือน 50/51 ; ต่างที่ 413 ของ body 20 KB ซึ่งเป็นความต่างที่ยอมรับ)
- `python3 compound28.py` — คำขอผสมที่ผิดสองอย่าง 28 แบบ (ต้อง 28/28)
- `python3 deep.py` — เทียบค่า/ชนิดซ้อน/links และ PATCH ที่ถูกปฏิเสธต้องไม่เปลี่ยนข้อมูล
