<?php
// application readiness (R2-M07): เชื่อมฐานข้อมูลด้วย credential ของแอปจริง — ต่างจาก "php-fpm รันอยู่"
try {
    $pdo = new PDO(sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_PORT') ?: '5432', getenv('DB_DATABASE')), getenv('DB_USERNAME'), getenv('DB_PASSWORD'), [PDO::ATTR_TIMEOUT => 3]);
    $pdo->query('select 1');
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'not ready: '.get_class($e)."\n");
    exit(1);
}
