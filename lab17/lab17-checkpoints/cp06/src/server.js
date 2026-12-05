// server.js — จุดเริ่มโปรแกรม: อ่าน config (ผิด = หยุดพร้อมข้อความ) แล้วเปิดพอร์ต
import fs from 'node:fs';
import { loadConfig } from './config.js';
import { createApp } from './app.js';

let config;
try { config = loadConfig(); } catch (e) { console.error(`ตั้งค่าไม่ถูกต้อง: ${e.message}`); process.exit(1); }
const tokens = JSON.parse(fs.readFileSync(new URL('../data/tokens.json', import.meta.url), 'utf8'));
const app = createApp({ tokens, rateLimit: config.rateLimit, logRequests: config.logRequests, exposeTestRoutes: config.exposeTestRoutes });
const server = app.listen(config.port, config.host, () => console.log(`Express พร้อมที่ http://${config.host}:${server.address().port}`));
server.on('error', (e) => { console.error(e.code === 'EADDRINUSE' ? `พอร์ต ${config.port} ถูกใช้อยู่แล้ว` : e.message); process.exit(1); });
