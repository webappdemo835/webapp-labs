<?php
// patch.php — ตัวติดตั้งแพตช์ chapter 17 (laravel-ai-patch) (ทำงานเหมือนกันบน Windows PowerShell และ WSL/Linux)
// php patch.php install|rollback|verify|snapshot <laravel-root> [snapshot-file]
// ติดตั้งแบบธุรกรรม: ทุกการกระทำจดลง .ch17-patch/journal.json ก่อนทำ; ล้มกลางทาง = กู้คืนเองด้วยบันทึกเดียวกัน
const MANIFEST = 'manifest.json';
$H = __DIR__;
[$cmd, $R] = [$argv[1] ?? '', rtrim($argv[2] ?? '', '/\\')];
$m = is_file("$H/" . MANIFEST) ? json_decode(file_get_contents("$H/" . MANIFEST), true) : null;
$J = "$R/.ch17-patch/journal.json";
function sha($p) { return is_file($p) ? hash_file('sha256', $p) : 'ABSENT'; }
function p($r, $f) { return $r . '/' . $f; }
function envLines($R) { return is_file("$R/.env") ? preg_split('/\r?\n/', file_get_contents("$R/.env")) : []; }
function envGet($R, $k) { foreach (envLines($R) as $l) if (strpos($l, "$k=") === 0) return $l; return 'ABSENT'; }
function envPut($R, $k, $line) { // line=null -> ลบคีย์
  $ls = envLines($R); $done = false; $out = [];
  foreach ($ls as $l) { if (strpos($l, "$k=") === 0) { if ($line !== null && !$done) $out[] = $line; $done = true; } else $out[] = $l; }
  if (!$done && $line !== null) { while ($out && end($out) === '') array_pop($out); $out[] = $line; $out[] = ''; }
  $raw = is_file("$R/.env") ? file_get_contents("$R/.env") : ''; $eol = strpos($raw, "\r\n") !== false ? "\r\n" : "\n";
  $new = implode($eol, $out); if ($new === $raw) return; // ไม่เปลี่ยน = ไม่เขียน (.env อ่านอย่างเดียวก็กู้คืนได้)
  if (@file_put_contents("$R/.env", $new) === false) throw new RuntimeException('cannot write .env');
}
function jsave($J, $j) { file_put_contents($J, json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); }
function rollback($R, $J) {
  if (!is_file($J)) { echo "not installed\n"; return 2; }
  $j = json_decode(file_get_contents($J), true);
  foreach (array_reverse($j['env'] ?? []) as $e) envPut($R, $e['key'], $e['before'] === 'ABSENT' ? null : $e['before']);
  foreach ($j['created'] ?? [] as $f) if (is_file(p($R, $f))) unlink(p($R, $f));
  foreach ($j['overwritten'] ?? [] as $f) { if (is_file("$R/.ch17-patch/bak/$f")) { @chmod(p($R, $f), 0666); copy("$R/.ch17-patch/bak/$f", p($R, $f)); } }
  $rm = function ($d) use (&$rm) { foreach (scandir($d) as $e) { if ($e === '.' || $e === '..') continue; $q = "$d/$e"; is_dir($q) ? $rm($q) : unlink($q); } rmdir($d); };
  $rm("$R/.ch17-patch");
  echo "rolled back\n"; return 0;
}
function snapshot($R, $m) {
  $o = [];
  foreach (array_merge(array_column($m['overwrite'], 'path'), array_column($m['create'], 'path')) as $f) $o[] = sha(p($R, $f)) . "  $f";
  foreach ($m['env'] as $e) $o[] = 'ENV ' . envGet($R, $e['key']);
  return implode("\n", $o) . "\n";
}
switch ($cmd) {
  case 'install':
    if (is_file($J)) { echo "already installed\n"; exit(2); }
    foreach ($m['overwrite'] as $o) if (sha(p($R, $o['path'])) !== $o['base_sha256']) { echo "REFUSE: {$o['path']} is not the expected base file (sha256 differs): the base must be taskboard14 lab_final WITH the chapter 16 Sanctum SPA patch installed — use the prepared copy\n"; exit(3); }
    foreach ($m['create'] as $c) if (is_file(p($R, $c['path']))) { echo "REFUSE: {$c['path']} already exists\n"; exit(3); }
    @mkdir("$R/.ch17-patch/bak", 0777, true);
    $j = ['overwritten' => [], 'created' => [], 'env' => []]; jsave($J, $j);
    try {
      foreach ($m['overwrite'] as $o) {
        $f = $o['path']; @mkdir(dirname("$R/.ch17-patch/bak/$f"), 0777, true);
        copy(p($R, $f), "$R/.ch17-patch/bak/$f"); $j['overwritten'][] = $f; jsave($J, $j);
        if (@copy("$H/files/$f", p($R, $f)) === false) throw new RuntimeException("copy failed: $f");
      }
      foreach ($m['create'] as $c) {
        $f = $c['path']; @mkdir(dirname(p($R, $f)), 0777, true);
        $j['created'][] = $f; jsave($J, $j);
        if (@copy("$H/files/$f", p($R, $f)) === false) throw new RuntimeException("copy failed: $f");
      }
      foreach ($m['env'] as $e) {
        $before = envGet($R, $e['key']); $j['env'][] = ['key' => $e['key'], 'before' => $before]; jsave($J, $j);
        if ($e['op'] === 'set') envPut($R, $e['key'], "{$e['key']}={$e['value']}");
        else { // append: ต่อท้ายค่าเดิมถ้ายังไม่มี
          $cur = $before === 'ABSENT' ? '' : substr($before, strlen($e['key']) + 1);
          $parts = array_values(array_filter(array_map('trim', explode(',', $cur))));
          if (!in_array($e['value'], $parts, true)) $parts[] = $e['value'];
          envPut($R, $e['key'], "{$e['key']}=" . implode(',', $parts));
        }
      }
    } catch (Throwable $t) { echo "FAILED: " . $t->getMessage() . " -> restoring\n"; exit(rollback($R, $J) === 0 ? 4 : 5); }
    echo "installed\n"; break;
  case 'rollback': exit(rollback($R, $J));
  case 'snapshot': file_put_contents($argv[3], snapshot($R, $m)); echo "snapshot written\n"; break;
  case 'verify': // ติดตั้งแล้วต้องตรงสัญญาทุกรายการ
    $bad = 0;
    foreach ($m['overwrite'] as $o) { $ok = sha(p($R, $o['path'])) === $o['patched_sha256']; echo ($ok ? 'OK   ' : 'FAIL ') . "overwrite {$o['path']}\n"; $bad += !$ok; }
    foreach ($m['create'] as $c) { $ok = sha(p($R, $c['path'])) === $c['sha256']; echo ($ok ? 'OK   ' : 'FAIL ') . "create    {$c['path']}\n"; $bad += !$ok; }
    foreach ($m['env'] as $e) { $l = envGet($R, $e['key']); $v = $l === 'ABSENT' ? '' : substr($l, strlen($e['key']) + 1);
      $ok = $e['op'] === 'set' ? $v === $e['value'] : in_array($e['value'], array_map('trim', explode(',', $v)), true);
      echo ($ok ? 'OK   ' : 'FAIL ') . "env       {$e['key']}\n"; $bad += !$ok; }
    echo $bad ? "VERIFY FAILED ($bad)\n" : "VERIFY OK\n"; exit($bad ? 1 : 0);
  case 'build-manifest': // ฝั่งผู้สอน/ผู้สร้างแพตช์: คำนวณ sha256 จาก lab_final จริง  php patch.php build-manifest <lab_final_root>
    $env = []; foreach (file("$H/env_keys.txt", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) { [$op, $kv] = explode(' ', $l, 2); [$k, $v] = explode('=', $kv, 2); $env[] = ['op' => $op, 'key' => $k, 'value' => $v]; }
    $ow = []; $cr = [];
    foreach (['config/services.php', 'routes/api.php', 'public/docs/openapi.yaml'] as $f) $ow[] = ['path' => $f, 'base_sha256' => sha(p($R, $f)), 'patched_sha256' => sha("$H/files/$f")];
    foreach (['app/Services/AiSuggestionClient.php', 'app/Services/UpstreamSuggestion.php', 'app/Services/OpenAICompatProvider.php', 'app/Http/Controllers/Api/V1/AiSuggestionController.php', 'tests/Feature/Ai/AiSuggestionSampleTest.php'] as $f) $cr[] = ['path' => $f, 'sha256' => sha("$H/files/$f")];
    file_put_contents("$H/" . MANIFEST, json_encode(['overwrite' => $ow, 'create' => $cr, 'env' => $env], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo "manifest written\n"; break;
  default: echo "usage: php patch.php install|rollback|verify|snapshot <laravel-root>\n"; exit(1);
}
