# taskboard-web (starter ของ Lab 16)

โครงเริ่มต้นที่รันได้ตั้งแต่ต้น: เติมโค้ดตามขั้นของ Lab ทีละขั้น

```powershell
npm.cmd ci
Copy-Item .env.example .env      # VITE_API_URL=http://127.0.0.1:8000
npm.cmd run dev                  # http://127.0.0.1:5173 (พอร์ตตายตัว)
npm.cmd run build                # tsc -b แล้ว vite build
npm.cmd run lint                 # oxlint --max-warnings 0
```

ต้องเริ่ม Laravel (API ของบทที่ 14 ที่ติดตั้งแพตช์ Sanctum SPA แล้ว) ที่ `http://127.0.0.1:8000` ก่อนจึงจะล็อกอินได้
