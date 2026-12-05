// check-secrets.mjs - scan a Git repository for keys/tokens/passwords. No dependencies. Node >= 26.
//   node check-secrets.mjs [--repo <folder>] [--history]
//   default: scans the files Git tracks now (git ls-files). --history: scans every line ever ADDED in any ref (git log --all -p),
//   so a key that was removed from the latest file is still found. Remove-from-latest is NOT a fix: a key that leaked must be rotated.
// Finds: non-empty AI_SERVICE_KEY / *_KEY / *_SECRET / *_TOKEN / PASSWORD assignments, "Bearer <token>", long random tokens (>= 32 chars of
// [A-Za-z0-9_-]), private key blocks. Empty values and obvious placeholders are fine. It scans SOURCE TEXT only: screenshots, JUnit/log files,
// Postman exports and run output must be checked by hand (README list). The history scan covers the refs it can reach in THIS repository, not proof that a secret never existed.
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import path from 'node:path';

const args = process.argv.slice(2);
const repo = args.includes('--repo') ? args[args.indexOf('--repo') + 1] : process.cwd();
const history = args.includes('--history');
const git = (a, opt = {}) => execFileSync('git', ['-C', repo, ...a], { encoding: 'utf8', maxBuffer: 1 << 30, ...opt });

const PLACEHOLDER = /^(|change-me|changeme|<[^>]*>|your[-_ a-z]*|example|xxx+|\*+|null|none|todo|replace[-_a-z ]*|\$\{[^}]*\}|\{\{[^}]*\}\})$/i;
const ASSIGN = /\b([A-Za-z0-9_]*(?:KEY|SECRET|TOKEN|PASSWORD|PASSWD|PWD)[A-Za-z0-9_]*)\s*[=:]\s*["']?([^\s"',;)]*)/gi;
const BEARER = /Bearer\s+([A-Za-z0-9._~+\/=-]{20,})/g;
const LONG = /(?<![A-Za-z0-9_-])[A-Za-z0-9_-]{32,}(?![A-Za-z0-9_-])/g;
const PRIVATE = /-----BEGIN [A-Z ]*PRIVATE KEY-----/;
const SKIP_FILE = /(^|\/)(package-lock\.json|composer\.lock|requirements\.txt|.*\.lock|.*\.min\.js|.*\.(png|jpg|jpeg|gif|pdf|zip|bundle))$/i;
const SHA_LIKE = /^[0-9a-f]{32,64}$/i;   // git hashes, sha256 in manifests

const mask = (s) => '***(' + s.length + ' chars)';   // never print any part of a value
function scanLine(line) {
  const hits = [];
  if (PRIVATE.test(line)) hits.push(['private key block', '-----BEGIN ... PRIVATE KEY-----']);
  for (const m of line.matchAll(ASSIGN)) {
    const v = m[2]; if (PLACEHOLDER.test(v) || /[()$\[\]]/.test(v) || /^[A-Za-z_]\w*\.[\w.]+$/.test(v)) continue;   // empty, placeholder, or a code expression (env('X'), settings.key)
    if (v.length >= 8) hits.push([`${m[1]} has a value`, mask(v)]);
  }
  for (const m of line.matchAll(BEARER)) if (!PLACEHOLDER.test(m[1]) && !/^\{\{|^<|^\$/.test(m[1])) hits.push(['Bearer token', mask(m[1])]);
  for (const m of line.matchAll(LONG)) if (!SHA_LIKE.test(m[0]) && /[0-9]/.test(m[0]) && /[A-Za-z]/.test(m[0]) && !/^[A-Za-z0-9]+-[a-z-]+$/.test(m[0]) && !m[0].includes('--')) hits.push(['long random-looking token', mask(m[0])]);
  return hits;
}
const found = [];
if (!history) {
  for (const f of git(['ls-files', '-z']).split('\0').filter(Boolean)) {
    if (SKIP_FILE.test(f)) continue;
    let text; try { text = readFileSync(path.join(repo, f), 'utf8'); } catch { continue; }
    if (text.includes('\0')) continue;
    text.split('\n').forEach((line, i) => scanLine(line).forEach(([why, shown]) => found.push({ where: `${f}:${i + 1}`, why, shown })));
  }
} else {
  let commit = '', file = '';
  const log = git(['log', '--all', '--full-history', '-p', '-m', '--no-color', '--format=@@COMMIT %H', '-U0']);
  for (const line of log.split('\n')) {
    if (line.startsWith('@@COMMIT ')) { commit = line.slice(9, 17); continue; }
    if (line.startsWith('+++ ')) { file = line.slice(6); continue; }
    if (!line.startsWith('+') || line.startsWith('+++')) continue;
    if (SKIP_FILE.test(file)) continue;
    scanLine(line.slice(1)).forEach(([why, shown]) => found.push({ where: `${commit}:${file}`, why, shown }));
  }
}
const uniq = [...new Map(found.map((f) => [f.where + f.why + f.shown, f])).values()];
console.log(`check-secrets ${history ? '(history: every line added in any ref)' : '(tracked files)'} repo=${repo}`);
for (const f of uniq) console.log(`  FOUND ${f.where}  ${f.why}  ${f.shown}`);
console.log(uniq.length ? `RESULT: ${uniq.length} finding(s) - rotate any real key; deleting it from the latest file is not enough` : 'RESULT: nothing found');
process.exit(uniq.length ? 1 : 0);
