# hw17-kit: ส่วน ai-service, Postman, check-secrets และ start-all (ผู้สอนแจกให้นักศึกษา)

คำสั่งทั้งหมดรันใน PowerShell บน Windows 11 ผู้ใช้ปกติ (ไม่ต้องแอดมิน) ใช้ `python -m ...` เสมอ ไม่เรียก `pip.exe`/`fastapi.exe`/`uvicorn.exe` ตรง ๆ (Smart App Control อาจบล็อกตัวสั่งรัน `.exe` ของแพ็กเกจ). ใช้ `python` ที่ตรวจแล้ว (`where.exe python`, `python -c "import sys;print(sys.executable)"`) ถ้าพิมพ์ `python` แล้วเปิด Microsoft Store ให้ใช้พาธเต็มของ Python ที่ติดตั้งไว้

## ai-service
```powershell
cd ai-service
python -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
.\.venv\Scripts\python.exe -m pip check
copy .env.example .env          # แล้วใส่คีย์ที่สร้างด้วยคำสั่งถัดไป (ห้าม commit .env)
.\.venv\Scripts\python.exe -c "import secrets;print(secrets.token_urlsafe(32))"
.\.venv\Scripts\python.exe -m uvicorn app:app --host 127.0.0.1 --port 8100 --no-access-log
```
- ระบุ `--host 127.0.0.1 --port 8100` ทุกครั้ง (ค่าเริ่มต้นของ uvicorn คือ 8000 ซึ่งชนกับ Laravel)
- ทางเลือกสำหรับพัฒนา: `.\.venv\Scripts\python.exe -m fastapi dev app.py --host 127.0.0.1 --port 8100` (มี reload และพิมพ์ access log ซึ่งมี path ของคำขอ; ใช้ uvicorn `--no-access-log` เมื่อตรวจนโยบาย log)
- ไม่มีคีย์/คีย์ไม่ตรง `^[A-Za-z0-9_-]{16,128}$`/`change-me` = บริการไม่ยอมเริ่ม
- เอกสาร: http://127.0.0.1:8100/docs และ /redoc (ดึงไฟล์จาก cdn.jsdelivr.net ถ้าเครือข่ายบล็อก ใช้ /openapi.json และ import เข้า Postman แทน) และ /openapi.json
- โหมดป่วน (เฉพาะ `APP_ENV=local`): `AI_CHAOS=slow:5` (หน่วง 1–10 วินาที) `error500` `rate429` `bad_json` ตั้งใน `.env` แล้วเริ่มบริการใหม่; `EXPOSE_TEST_ROUTES=1` เปิด route ทดสอบข้อผิดพลาดไม่คาดคิด

### งานของนักศึกษา (หาคำว่า `# STUDENT:` ในโค้ด)
| รหัส | งาน | เกณฑ์ |
|---|---|---|
| S1 | ใช้ `SuggestIn`/`SuggestOut` ใน `schemas.py` โดยไม่ลดความเข้ม และเพิ่มเทสต์ 422 ของกลุ่มใน `tests/test_student.py` | 1.1 |
| S2 | ฝึกโมเดลจากข้อมูลของกลุ่ม (`data/train.csv`) และเรียก `tinynb.predict` | 2.1–2.3 |
| S3 | เลือก `NEEDS_REVIEW_BELOW` จากชุดฝึก/validation (ไม่ใช่ชุดทดสอบ) พร้อมเหตุผล | 2.1, 2.3 |
| S4 | ข้อมูลฝึก ≥ 40 แถว ทุกหมวด ≥ 8, `data/test.csv` ≥ 12 แถวทุกหมวด ไม่ซ้ำ/ใกล้เคียงชุดฝึก, รายงานประเมินด้วย `python evaluate.py` | 2.1–2.2 |

ตรวจตัวเอง: `.\.venv\Scripts\python.exe tests\unit_checks.py` (TinyNB เทียบ `tests/expected.json`, สัญญา I/O, กติกา title, ตรวจคีย์) แล้ว `.\.venv\Scripts\python.exe tests\make_expected.py` เมื่อข้อมูลฝึกเปลี่ยน (ค่าที่คาดจะเปลี่ยนตามข้อมูลของกลุ่ม) และ `tests\http_checks.py` กับบริการที่รันอยู่ (ตั้งตัวแปร `AI_KEY` เป็นคีย์ของคุณในหน้าต่างนั้น ห้ามพิมพ์คีย์ลงไฟล์) pytest เป็น [เสริม]: `python -m pip install pytest` แล้ว `python -m pytest tests`

## Postman / Newman
`postman/` มีโครง collection, environment (ค่า `ai_key` ว่าง) และ `test-matrix.md` ต้องทำให้ครบ ≥ 10 คำขอ รัน Newman (จาก `tools/` ของ Lab ที่ติดตั้งด้วย `npm.cmd ci` แล้ว):
```powershell
node.exe .\node_modules\newman\bin\newman.js run ..\postman\ai-service.postman_collection.json -e ..\postman\ai-service.local.postman_environment.json --env-var "ai_key=<คีย์ที่ใช้รันบริการ>" -r cli,junit --reporter-junit-export ..\postman\results\junit.xml
```
ตรวจ negative control: เริ่มบริการด้วย `AI_CHAOS=bad_json` แล้ว Newman ต้องล้ม (exit code 1)

## check-secrets
```powershell
node.exe check-secrets.mjs            # ไฟล์ที่ Git ติดตาม
node.exe check-secrets.mjs --history  # ทุกบรรทัดที่เคยถูกเพิ่มในทุก ref
```
ลบคีย์ออกจากไฟล์ล่าสุดไม่ทำให้ปลอดภัย: คีย์ที่เคยหลุดต้องหมุนใหม่ เครื่องมือนี้สแกนซอร์สเท่านั้น ต้องตรวจเองอีก 6 อย่าง: ภาพหน้าจอ, ไฟล์ JUnit, ไฟล์ log, Postman export, ผลรันที่คัดลอกลงเอกสาร, ไฟล์ `.env` ที่ไม่ได้ถูก Git ติดตามแต่อยู่ใน zip

## ส่งงานแบบ zip
แนบ `group.bundle` (`git bundle create group.bundle --all`) และ `SUBMISSION_SHA.txt` (SHA ของ commit ที่ส่ง) แยกไฟล์ ไม่รวม `.venv`, `node_modules`, `vendor`, `.env`, `__pycache__`, log

## ผู้ตรวจ: ตรวจ bundle
```powershell
git bundle verify group.bundle
git clone --mirror group.bundle mirror.git        # ไม่ใช้ clone ธรรมดา: ไม่เก็บ refs/stash, refs/notes
git -C mirror.git cat-file -t <SHA จาก SUBMISSION_SHA.txt>
node.exe check-secrets.mjs --repo mirror.git --history
```
เทียบซอร์สใน zip กับ commit: แตก zip แล้วใช้ index ชั่วคราว (`GIT_DIR=mirror.git GIT_WORK_TREE=<โฟลเดอร์ที่แตก> GIT_INDEX_FILE=<ไฟล์ชั่วคราว>`: `git read-tree <SHA>`, `git add -A`, `git diff --cached --name-status <SHA>`) ไม่มีผลต่าง = ตรง ผลสแกนครอบคลุมประวัติที่ส่งและเข้าถึงได้จาก ref ใน bundle ไม่ใช่การพิสูจน์ว่าความลับไม่เคยมีอยู่

## start-all
`start-all.ps1` และ `start-all.cmd` เปิดบริการตามพอร์ตตายตัว (ai-service 8100, Laravel 8000, React 5173) ตรวจ listener ก่อนและหลังเริ่ม ไม่ฆ่า process ที่ไม่ได้เริ่มเอง ถ้าพอร์ตชนจะแจ้งเจ้าของและหยุด `.\start-all.ps1 -Only ai`, `.\start-all.ps1 -Stop` ไฟล์ `.ps1` ที่ดาวน์โหลดมาอาจถูกบล็อกแม้นโยบายเครื่องเป็น Unrestricted (เครื่องหมาย Zone.Identifier) ให้ใช้ `start-all.cmd` ซึ่งทำงานเหมือนกัน หรือคำสั่งมือในหัวข้อ ai-service; ห้ามตั้ง ExecutionPolicy ทั้งเครื่อง

## ชุดแพ็กเกจออฟไลน์ (ผู้สอน, Python 3.15 เท่านั้น)
```powershell
python -m pip download -r ai-service\requirements.txt -d wheelhouse --only-binary=:all: --platform win_amd64 --python-version 3.15
python -m venv .venv
.\.venv\Scripts\python.exe -m pip install --no-index --find-links wheelhouse -r requirements.txt
```
ห้ามใช้ wheelhouse ของ 3.15 กับ Python 3.14 (ต้องสร้างและทดสอบแยก)
