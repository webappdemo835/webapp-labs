#!/usr/bin/env bash
# download-attachment.sh API_DIR ATTACHMENT_ID — ดาวน์โหลดไฟล์แนบ "ผ่านแอป" (route attachments.download + policy) โดยส่งคำขอเข้า kernel ของแอปในโปรเซสเดียว
# แล้วพิมพ์ HTTP status, จำนวนไบต์ และ sha256 ของเนื้อหาที่ได้ — เทียบกับ files.sha256 ของชุดสำรอง (ไม่ใช่แค่ดูว่าไฟล์มีอยู่ในดิสก์)
set -eu
api=${1:?API_DIR}; id=${2:?ATTACHMENT_ID}; cd "$api"
ATT_ID=$id php artisan tinker --execute '
$u = App\Models\User::where("role", "admin")->first();
$a = App\Models\Attachment::findOrFail((int) getenv("ATT_ID"));
auth()->setUser($u);
$req = Illuminate\Http\Request::create("/attachments/".$a->id, "GET");
$req->setUserResolver(fn () => $u);
$res = app()->handle($req);
ob_start(); $res->sendContent(); $c = ob_get_clean();
if (! $c && $res instanceof Symfony\Component\HttpFoundation\BinaryFileResponse) { $c = file_get_contents($res->getFile()->getPathname()); }
echo "HTTP ".$res->getStatusCode()." ".$a->path." bytes=".strlen($c)." sha256=".hash("sha256", $c);' 2>&1 | tail -1
