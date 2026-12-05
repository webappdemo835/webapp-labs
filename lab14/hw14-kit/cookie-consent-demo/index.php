<?php
require __DIR__.'/bootstrap.php';
page_start('หน้าแรก');
?>
<h1>ร้านหนังสือตัวอย่าง</h1>
<p>หน้าสาธิต Cookie Consent แบบ opt-in ของวิชา — ไม่มีการขายจริง ข้อมูลทั้งหมดเป็นข้อมูลสมมติ</p>
<p>ลองเปิด DevTools (F12) แท็บ Application &gt; Cookies และแท็บ Network ก่อนกดปุ่มใด ๆ: ต้องไม่มี <code>demo_stats_id</code> และไม่มีคำขอ <code>stats.js</code> / <code>stats.php</code></p>
<?php page_end();
