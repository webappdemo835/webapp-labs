// title_rules.js — กติกาชื่องานเดียวกับ Laravel (ผู้สอนเตรียมให้ นักศึกษาไม่ต้องเขียน)
//  1) trim = ตัดสองปลายด้วยอักขระชุดเดียวกับ Laravel Str::trim (วัดด้วยการกวาด U+0000–U+10FFFF ได้ 65 code point)
//  2) ความยาว = จำนวน Unicode code point หลัง trim (ไม่ใช้ .length ซึ่งนับหน่วย UTF-16) ช่วงที่ใช้ได้ 1–100
export const TRIM_RANGES = [[0x0,0x0],[0x9,0xD],[0x20,0x20],[0x85,0x85],[0xA0,0xA0],[0xAD,0xAD],[0x34F,0x34F],[0x61C,0x61C],[0x115F,0x1160],[0x1680,0x1680],[0x17B4,0x17B5],[0x180E,0x180E],[0x2000,0x200F],[0x2028,0x2029],[0x202F,0x202F],[0x205F,0x2065],[0x206A,0x206F],[0x2800,0x2800],[0x3000,0x3000],[0x3164,0x3164],[0xFEFF,0xFEFF],[0xFFA0,0xFFA0],[0x1D159,0x1D159],[0x1D173,0x1D17A],[0xE0020,0xE0020]];
const cls = TRIM_RANGES.map(([a, b]) => a === b ? `\\u{${a.toString(16)}}` : `\\u{${a.toString(16)}}-\\u{${b.toString(16)}}`).join('');
const RE = new RegExp(`^[${cls}]+|[${cls}]+$`, 'gu');
export const trimTitle = (s) => s.replace(RE, '');
export const codePointLength = (s) => [...s].length;
export const isTrimmed = (cp) => TRIM_RANGES.some(([a, b]) => cp >= a && cp <= b);
