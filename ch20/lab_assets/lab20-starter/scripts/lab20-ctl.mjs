#!/usr/bin/env node
// lab20-ctl.mjs — เริ่ม/หยุด/ตรวจบริการของ Lab 20 โดยบันทึก PID ราก + ต้นไม้โปรเซสของตัวเอง (ทำงานเหมือนกันบน Windows และ WSL/Linux)
// ใช้: node lab20-ctl.mjs start|stop|restart|status|tree <บริการ>      บริการ: laravel reverb vite preview fastapi express
//      node lab20-ctl.mjs stop-all | status-all | ports
// หยุดเฉพาะต้นไม้ที่ตัวเองสร้าง: Windows = taskkill /PID <ราก> /T /F (ไม่ใช้ /IM ไม่ใช้ Stop-Process); Linux = ส่งสัญญาณทั้งกลุ่มโปรเซส
// พาธ (ตั้งผ่านตัวแปรสภาพแวดล้อมได้): LAB20_LARAVEL LAB20_WEB LAB20_FASTAPI LAB20_EXPRESS  ค่าเริ่มต้น = โฟลเดอร์พี่น้องของโฟลเดอร์ที่รันคำสั่ง
//      LAB20_PHP (php) LAB20_PY (python) LAB20_STATE (โฟลเดอร์เก็บ PID/log; ค่าเริ่มต้น ./.lab20)
import { spawn, spawnSync, execFileSync } from 'node:child_process'
import fs from 'node:fs'
import net from 'node:net'
import http from 'node:http'
import path from 'node:path'

const WIN = process.platform === 'win32'
const cwd = process.cwd()
const env = process.env
const dirs = {
  laravel: env.LAB20_LARAVEL ?? path.join(cwd, 'taskboard14'),
  web: env.LAB20_WEB ?? path.join(cwd, 'taskboard-web'),
  fastapi: env.LAB20_FASTAPI ?? path.join(cwd, 'fastapi'),
  express: env.LAB20_EXPRESS ?? path.join(cwd, 'taskboard-node'),
}
const state = env.LAB20_STATE ?? path.join(cwd, '.lab20')
const php = env.LAB20_PHP ?? 'php'
const py = env.LAB20_PY ?? (WIN ? 'python' : 'python3')
const npm = WIN ? 'npm.cmd' : 'npm'

const SERVICES = {
  laravel: { port: 8000, dir: dirs.laravel, cmd: php, args: ['artisan', 'serve', '--host=127.0.0.1', '--port=8000', '--no-reload'], health: { path: '/up', ok: [200] } },
  reverb: { port: 8090, dir: dirs.laravel, cmd: php, args: ['artisan', 'reverb:start', '--host=127.0.0.1', '--port=8090'], health: { path: '/up', ok: [200] } },
  vite: { port: 5173, dir: dirs.web, cmd: npm, args: ['run', 'dev'], health: { path: '/', ok: [200] }, shell: WIN },
  preview: { port: 5173, dir: dirs.web, cmd: npm, args: ['run', 'preview'], health: { path: '/', ok: [200] }, shell: WIN },
  fastapi: { port: 8030, dir: dirs.fastapi, cmd: py, args: ['-m', 'uvicorn', 'main:app', '--host', '127.0.0.1', '--port', '8030'], health: { path: '/docs', ok: [200] } },
  express: { port: 3000, dir: dirs.express, cmd: 'node', args: ['src/server.js'], health: { path: '/api/v1/tasks', ok: [401] } }, // Express ไม่มี /up: 401 = ตอบแล้ว
}
const ALL_PORTS = [8000, 8090, 5173, 8030, 3000, 4173, 8097, 8095]

fs.mkdirSync(state, { recursive: true })
const pidFile = (s) => path.join(state, `${s}.pid`)
const readPid = (s) => (fs.existsSync(pidFile(s)) ? Number(fs.readFileSync(pidFile(s), 'utf8').trim()) : null)
const alive = (pid) => {
  if (!pid) return false
  try { process.kill(pid, 0); return true } catch (e) { return e.code === 'EPERM' }
}
const sleep = (ms) => new Promise((r) => setTimeout(r, ms))

function portBusy(port) {
  return new Promise((resolve) => {
    const s = net.connect({ host: '127.0.0.1', port })
    s.once('connect', () => { s.destroy(); resolve(true) })
    s.once('error', () => resolve(false))
    s.setTimeout(800, () => { s.destroy(); resolve(false) })
  })
}
function httpStatus(port, p) {
  return new Promise((resolve) => {
    const req = http.get({ host: '127.0.0.1', port, path: p, timeout: 2000, headers: { Accept: 'text/html,application/json' } }, (res) => { res.resume(); resolve(res.statusCode) })
    req.on('error', () => resolve(0)); req.on('timeout', () => { req.destroy(); resolve(0) })
  })
}
// ต้นไม้โปรเซส: Windows ใช้ CIM (ParentProcessId) ผ่าน powershell.exe; Linux ใช้ ps
function tree(root) {
  if (!root) return []
  if (WIN) {
    const ps = `$all=Get-CimInstance Win32_Process|Select ProcessId,ParentProcessId,Name;$ids=@(${root});$q=@(${root});while($q.Count){$n=@();foreach($p in $all){if($q -contains $p.ParentProcessId -and $ids -notcontains $p.ProcessId){$ids+=$p.ProcessId;$n+=$p.ProcessId}};$q=$n};$all|?{$ids -contains $_.ProcessId}|%{"$($_.ProcessId) $($_.Name)"}`
    const r = spawnSync('powershell.exe', ['-NoProfile', '-Command', ps], { encoding: 'utf8' })
    return (r.stdout ?? '').split(/\r?\n/).filter(Boolean)
  }
  const r = spawnSync('ps', ['-eo', 'pid,ppid,comm', '--no-headers'], { encoding: 'utf8' })
  const rows = (r.stdout ?? '').split('\n').map((l) => l.trim().split(/\s+/)).filter((c) => c.length >= 3)
  const ids = [root]; const out = []
  for (let i = 0; i < ids.length; i++) for (const [pid, ppid, comm] of rows) if (Number(ppid) === ids[i] && !ids.includes(Number(pid))) ids.push(Number(pid))
  for (const [pid, , comm] of rows) if (ids.includes(Number(pid))) out.push(`${pid} ${comm}`)
  return out
}
function killTree(pid) {
  if (WIN) {
    // ราก (เช่น npm.cmd/cmd.exe) อาจจบไปแล้วโดยที่ลูกยังค้าง: taskkill /T กับ PID ที่ไม่มีแล้วไม่ทำอะไร → หยุดรากและทุกโปรเซสที่ยังอยู่ในต้นไม้ที่เดินได้ (ด้วย PID ที่ตัวเองบันทึก ไม่ใช้ชื่อโปรแกรม)
    const ids = [pid, ...tree(pid).map((l) => Number(l.split(' ')[0]))]
    for (const id of new Set(ids)) spawnSync('taskkill', ['/PID', String(id), '/T', '/F'], { stdio: 'ignore' })
    return
  }
  const ids = tree(pid).map((l) => Number(l.split(' ')[0]))
  for (const id of ids.reverse()) { try { process.kill(id, 'SIGTERM') } catch {} }
  setTimeout(() => { for (const id of ids) { try { process.kill(id, 'SIGKILL') } catch {} } }, 1500).unref()
}

async function start(name) {
  const svc = SERVICES[name]; if (!svc) { console.error(`ไม่รู้จักบริการ ${name}`); process.exit(2) }
  const old = readPid(name)
  if (alive(old)) { console.log(`${name}: ทำงานอยู่แล้ว (PID ราก ${old})`); return }
  if (await portBusy(svc.port)) { console.error(`${name}: พอร์ต ${svc.port} ไม่ว่าง (มีโปรเซสอื่นใช้อยู่ — lab20-ctl จะไม่หยุดโปรเซสที่ตัวเองไม่ได้สร้าง)`); process.exit(3) }
  if (!fs.existsSync(svc.dir)) { console.error(`${name}: ไม่พบโฟลเดอร์ ${svc.dir} (ตั้ง LAB20_* หรือรันจากโฟลเดอร์ทำงาน)`); process.exit(2) }
  const out = fs.openSync(path.join(state, `${name}.out.log`), 'w'); const err = fs.openSync(path.join(state, `${name}.err.log`), 'w')
  const child = spawn(svc.cmd, svc.args, { cwd: svc.dir, detached: true, stdio: ['ignore', out, err], shell: !!svc.shell, windowsHide: true, env: { ...env, ...(name === 'express' ? { PORT: '3000' } : {}) } })
  child.unref(); fs.writeFileSync(pidFile(name), String(child.pid))
  for (let i = 0; i < 60; i++) {
    await sleep(500)
    const st = await httpStatus(svc.port, svc.health.path)
    if (svc.health.ok.includes(st)) { console.log(`${name}: พร้อม พอร์ต ${svc.port} HTTP ${st} (PID ราก ${child.pid}, ต้นไม้ ${tree(child.pid).length} โปรเซส)`); return }
    if (!alive(child.pid)) break
  }
  console.error(`${name}: ไม่พร้อมใน 30 วินาที — ดู ${path.join(state, name + '.err.log')}`); process.exit(4)
}
async function stop(name) {
  const svc = SERVICES[name]; const pid = readPid(name)
  if (!pid) { console.log(`${name}: ไม่มี PID ที่ lab20-ctl บันทึกไว้ (ไม่แตะโปรเซสอื่น)`); return }
  const before = tree(pid)
  killTree(pid)
  for (let i = 0; i < 20; i++) { await sleep(500); if (!(await portBusy(svc.port))) break }
  fs.rmSync(pidFile(name), { force: true })
  const busy = await portBusy(svc.port)
  console.log(`${name}: หยุดต้นไม้ PID ราก ${pid} (${before.length} โปรเซส) พอร์ต ${svc.port} ${busy ? 'ยังไม่คืน' : 'คืนแล้ว'}`)
  if (busy) process.exitCode = 5
}
async function status(name) {
  const svc = SERVICES[name]; const pid = readPid(name)
  const st = await httpStatus(svc.port, svc.health.path)
  console.log(`${name}: พอร์ต ${svc.port} ${(await portBusy(svc.port)) ? 'ใช้อยู่' : 'ว่าง'} HTTP ${st || '-'} PID ราก ${pid ?? '-'} ${pid && alive(pid) ? '(ทำงาน)' : ''}`)
}
const [cmd, name] = process.argv.slice(2)
switch (cmd) {
  case 'start': await start(name); break
  case 'stop': await stop(name); break
  case 'restart': await stop(name); await start(name); break
  case 'status': await status(name); break
  case 'tree': console.log(tree(readPid(name)).join('\n')); break
  case 'stop-all': for (const n of Object.keys(SERVICES)) if (readPid(n)) await stop(n); break
  case 'status-all': for (const n of Object.keys(SERVICES)) await status(n); break
  case 'ports': for (const p of ALL_PORTS) console.log(`พอร์ต ${p}: ${(await portBusy(p)) ? 'ไม่ว่าง' : 'ว่าง'}`); break
  default: console.error('ใช้: node lab20-ctl.mjs start|stop|restart|status|tree <laravel|reverb|vite|preview|fastapi|express> | stop-all | status-all | ports'); process.exit(1)
}
