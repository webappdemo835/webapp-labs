<?php

// ค่าของแอปจำลอง: อ่าน .env ที่นี่ที่เดียว (โค้ดส่วนอื่นใช้ config('vulnlab.csp') — ทำงานได้แม้สั่ง config:cache)
return [
    // off = ไม่ส่ง Content-Security-Policy (baseline), on = ส่ง  default-src 'self'; frame-ancestors 'none'
    'csp' => strtolower((string) env('VULNLAB_CSP', 'off')) === 'on' ? 'on' : 'off',
];
