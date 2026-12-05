<?php
require __DIR__.'/bootstrap.php';
page_start('นโยบายคุกกี้');
$state = consent_state();
?>
<h1>นโยบายคุกกี้ (รุ่น <?= e(POLICY_VERSION) ?>)</h1>
<table>
  <tr><th>ชื่อ</th><th>วัตถุประสงค์</th><th>ผู้ตั้ง</th><th>อายุ</th><th>ฐาน</th><th>จำเป็น/ไม่จำเป็น</th></tr>
  <tr><td><code>cc_consent</code></td><td>จำตัวเลือกยอมรับ/ปฏิเสธ/ถอน ไม่ให้ถามซ้ำทุกหน้า</td><td>เว็บนี้ (consent.php)</td><td><?= CONSENT_DAYS ?> วัน</td><td>จำเป็นต่อการทำงานของการขอความยินยอมเอง</td><td>จำเป็น</td></tr>
  <tr><td><code>demo_stats_id</code></td><td>รหัสสุ่มนับสถิติการเข้าชมหน้า (จำลอง)</td><td>เว็บนี้ (stats.php)</td><td><?= STATS_DAYS ?> วัน</td><td>ความยินยอม (มาตรา 19)</td><td>ไม่จำเป็น</td></tr>
</table>
<h2 id="settings">ตั้งค่า / ถอนความยินยอม</h2>
<p>สถานะตอนนี้: <?= e($state ?? 'ยังไม่เลือก') ?></p>
<form method="post" action="/consent.php" class="choices">
  <input type="hidden" name="back" value="/cookies.php">
  <?php if ($state === 'accepted'): ?>
    <button type="submit" name="choice" value="withdrawn" class="choice">ถอนความยินยอม</button>
  <?php else: ?>
    <button type="submit" name="choice" value="accepted" class="choice">ยอมรับคุกกี้สถิติ</button>
    <button type="submit" name="choice" value="rejected" class="choice">ปฏิเสธคุกกี้สถิติ</button>
  <?php endif; ?>
</form>
<p>การถอนทำได้ง่ายเท่ากับการให้ (ปุ่มเดียว) — คุกกี้ <code>demo_stats_id</code> ถูกลบและไม่มีการเก็บสถิติต่อจากนั้น</p>
<?php page_end();
