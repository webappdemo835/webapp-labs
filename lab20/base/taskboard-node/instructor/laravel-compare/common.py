# common.py — ใช้ร่วมของสคริปต์เทียบ Laravel กับ Express (ผู้สอน; รันด้วย python3 ใน WSL หรือ Windows ที่มี Python)
# สภาพแวดล้อม: LV_TOKENS = ไฟล์ name=token (adm, mem, mem3, gst, ro) ของ Laravel ; LV_PORT (8000) ; EX_PORT (3000) ; EX_DIR = โฟลเดอร์ lab_final (อ่าน data/tokens.json)
import json, http.client, os
LV_TOKENS = os.environ.get('LV_TOKENS', os.path.expanduser('~/.cache/webapp/ch17_build/lv_tokens.txt'))
EX_DIR = os.environ.get('EX_DIR', os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..'))
lv = dict(l.strip().split('=', 1) for l in open(LV_TOKENS) if '=' in l)
ex = {t['name']: k for k, t in json.load(open(os.path.join(EX_DIR, 'data', 'tokens.json'), encoding='utf8')).items()}
TOK = {'L': {'adm': lv['adm'], 'mem': lv['mem'], 'gst': lv['gst'], 'ro': lv['ro'], 'bad': 'not-a-token'},
       'E': {'adm': ex['tokenAdmin'], 'mem': ex['tokenMember'], 'gst': ex['tokenGuestWrite'], 'ro': ex['tokenReadOnly'], 'bad': 'not-a-token'}}
PORT = {'L': int(os.environ.get('LV_PORT', 8000)), 'E': int(os.environ.get('EX_PORT', 3000))}
def call(side, method, path, who='adm', body=None, ctype='application/json', raw=None, noauth=False):
    c = http.client.HTTPConnection('127.0.0.1', PORT[side], timeout=20)
    h = {'Accept': 'application/json'}
    if not noauth: h['Authorization'] = 'Bearer ' + TOK[side][who]
    data = raw.encode() if raw is not None else (json.dumps(body, ensure_ascii=False).encode() if body is not None else None)
    if data is not None and ctype: h['Content-Type'] = ctype
    c.request(method, path, body=data, headers=h); r = c.getresponse(); b = r.read().decode(errors='replace')
    try: j = json.loads(b)
    except Exception: j = None
    return r.status, (r.getheader('Content-Type') or '').split(';')[0], j, dict((k.lower(), v) for k, v in r.getheaders())
