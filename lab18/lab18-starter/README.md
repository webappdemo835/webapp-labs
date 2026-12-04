# lab18-starter — ชุดแจก Lab 18 (ช่องว่างเหลือให้นักศึกษาเติม)

ใช้กับ WSL (Ubuntu) บัญชีผู้ใช้ปกติ ไม่ต้องใช้ sudo. ภาษาของคำอธิบายในไฟล์เป็นไทย; คำสั่งและชื่อไฟล์เป็นอังกฤษตามเดิม

## ขั้นตอนสั้น ๆ
1. `./check-lab.sh a` (หรือ `check-lab.ps1` ฝั่ง Windows) ตรวจเครื่อง: พอร์ต 8080/8443/8081/3000 ว่าง, nginx/php-fpm8.4/composer มี, PostgreSQL ที่ 127.0.0.1:5432 (ใน WSL เอง)
2. `./init-lab.sh` สร้างโฟลเดอร์ทำงาน `~/lab18` จากแม่แบบใน `lab/` แล้วเติมพอร์ต/พาธให้ตรงเครื่อง
3. ส่วน A (nginx + php-fpm ผู้ใช้ปกติ): ทำตามสไลด์ A0–A13 เติม `<<เติม ...>>` ใน `lab/nginx/stages/*.conf`
4. ส่วน B (Docker Compose): `./prepare-docker.sh` แล้วเติมช่องว่างใน `docker/Dockerfile` และ `docker/compose.yaml` จากนั้น `./bootstrap.sh`
5. `app-release.tar.gz`/`web-dist.tar.gz` = แพ็กเกจ taskboard และหน้าบ้านที่ build แล้ว (ตรวจด้วย `SHA256SUMS`)

## ช่องว่าง
`grep -rn '<<เติม' lab docker` แสดงที่ยังไม่ได้เติม. ถ้ายังเหลือ nginx -t / docker compose config จะล้ม (ตั้งใจ)
ติดขัด: ใช้จุดตรวจ `lab18-checkpoints/cp-A6`, `cp-A10`, `cp-B6` (สคริปต์สร้างสถานะที่ถูกต้องของขั้นนั้น)

## setup/ (ติดตั้งเครื่องมือ รันครั้งเดียวใน WSL หรือ Codespace ของตัวเอง)
- `sudo bash setup/wsl_root_install.sh` ติดตั้ง `nginx`, `docker.io`, `docker-compose-v2`, `uidmap` ปิด Nginx ของระบบ เพิ่มผู้ใช้ที่เรียก `sudo` เข้ากลุ่ม `docker` (ต้องรันจากบัญชีปกติด้วย `sudo` ไม่ใช่ root) แล้วปิด-เปิด Ubuntu ใหม่
- `sudo bash setup/install-lab-tools.sh` ติดตั้ง PHP 8.4 (FPM, CLI, ส่วนขยาย) จาก packages.sury.org, Composer (ตรวจ SHA-384), Node.js + npm, mkcert, python3, bind9-dnsutils (คำสั่ง nslookup และ dig)
- รันซ้ำได้ ผลเท่าเดิม; ตรวจผลด้วย `./check-lab.sh a`
- `sudo bash setup/install-postgres18.sh` ติดตั้ง PostgreSQL 18 ใน Ubuntu ของตน (ไม่ใช้ PostgreSQL ฝั่ง Windows ไม่ต้องตั้ง `.wslconfig`) ถ้า WSL ไม่มี systemd เริ่มบริการด้วย `sudo service postgresql start`
- `bash setup/create-lab-db.sh` (ผู้ใช้ปกติ ไม่ใช้ sudo) สร้างฐาน `lab18_me` กับ `lab18_other` และเก็บค่าของเราไว้ใน `~/lab18-db.txt` สิทธิ์ 600
