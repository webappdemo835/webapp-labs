// server.js — cp01: อ่าน config แล้วเปิดพอร์ต (ยังไม่มี token)
import { loadConfig } from './config.js';
import { createApp } from './app.js';

let config;
try { config = loadConfig(); } catch (e) { console.error(`ตั้งค่าไม่ถูกต้อง: ${e.message}`); process.exit(1); }
const server = createApp().listen(config.port, config.host, () => console.log(`Express พร้อมที่ http://${config.host}:${server.address().port}`));
server.on('error', (e) => { console.error(e.code === 'EADDRINUSE' ? `พอร์ต ${config.port} ถูกใช้อยู่แล้ว` : e.message); process.exit(1); });
