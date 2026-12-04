# compound28.py — คำขอผสมที่ผิดสองอย่าง 28 แบบ: Laravel กับ Express ต้องได้ (status, content-type) เหมือนกันและตรงลำดับที่กำหนด
from common import *
import json
BAD='{"title":'; INV='{"title":""}'; OKB='{"project_id":1,"title":"x"}'
CASES = [
 ('C1 invalid token + malformed JSON (POST)', 'POST','/api/v1/tasks',dict(who='bad',raw=BAD),401),
 ('C2 invalid token + wrong Content-Type (POST)','POST','/api/v1/tasks',dict(who='bad',raw=OKB,ctype='text/plain'),401),
 ('C3 invalid token + body 20 KB (POST)','POST','/api/v1/tasks',dict(who='bad',raw=json.dumps({'title':'x'*20000})),401),
 ('C4 no token + malformed JSON (PATCH)','PATCH','/api/v1/tasks/1',dict(noauth=True,raw=BAD),401),
 ('C5 nonexistent task + malformed JSON (PATCH)','PATCH','/api/v1/tasks/999999',dict(raw=BAD),404),
 ('C6 nonexistent task + wrong Content-Type (PATCH)','PATCH','/api/v1/tasks/999999',dict(raw=INV,ctype='text/plain'),404),
 ('C7 nonexistent task + invalid body (PATCH)','PATCH','/api/v1/tasks/999999',dict(raw=INV),404),
 ('C8 nonexistent task + body 20 KB (PATCH)','PATCH','/api/v1/tasks/999999',dict(raw=json.dumps({'title':'x'*20000})),404),
 ('C9 non-numeric id + malformed JSON (PATCH)','PATCH','/api/v1/tasks/abc',dict(raw=BAD),404),
 ('C10 unsupported method PUT + malformed JSON','PUT','/api/v1/tasks/1',dict(raw=BAD),405),
 ('C11 unsupported method DELETE collection + invalid body','DELETE','/api/v1/tasks',dict(raw=INV),405),
 ('C12 unsupported method + invalid token','PUT','/api/v1/tasks/1',dict(who='bad',raw=BAD),405),
 ('C13 guest + invalid body (POST)','POST','/api/v1/tasks',dict(who='gst',raw='{"title":""}'),None),
 ('C14 member, others task + invalid body (PATCH 3)','PATCH','/api/v1/tasks/3',dict(who='mem',raw='{"title":""}'),403),
 ('C15 member, others task + unknown field (PATCH 3)','PATCH','/api/v1/tasks/3',dict(who='mem',raw='{"zzz":1}'),403),
 ('C16 member, others task + malformed JSON (PATCH 3)','PATCH','/api/v1/tasks/3',dict(who='mem',raw=BAD),400),
 ('C17 member, others task + wrong Content-Type (PATCH 3)','PATCH','/api/v1/tasks/3',dict(who='mem',raw=INV,ctype='text/plain'),415),
 ('C18 member DELETE (admin only)','DELETE','/api/v1/tasks/6',dict(who='mem'),403),
 ('C19 own task + invalid status + skip (422 vs 409)','PATCH','/api/v1/tasks/5',dict(who='mem',raw='{"status":"done","zzz":1}'),422),
 ('C21 read-only token + nonexistent task (PATCH)','PATCH','/api/v1/tasks/999999',dict(who='ro',raw=INV),None),
 ('C22 read-only token + malformed JSON, existing task (PATCH)','PATCH','/api/v1/tasks/5',dict(who='ro',raw=BAD),None),
 ('C23 read-only token + invalid body, existing task (PATCH)','PATCH','/api/v1/tasks/5',dict(who='ro',raw=INV),None),
 ('C24 read-only token + unknown task GET','GET','/api/v1/tasks/999999',dict(who='ro'),None),
 ('C25 read-only token + malformed JSON (POST)','POST','/api/v1/tasks',dict(who='ro',raw=BAD),None),
 ('C26 read-only token + wrong Content-Type (POST)','POST','/api/v1/tasks',dict(who='ro',raw=OKB,ctype='text/plain'),None),
 ('C27 read-only token + valid body (POST)','POST','/api/v1/tasks',dict(who='ro',raw=OKB),None),
 ('C28 read-only token + DELETE nonexistent','DELETE','/api/v1/tasks/999999',dict(who='ro'),None),
 ('C20 own task skip status todo->done only','PATCH','/api/v1/tasks/5',dict(who='mem',raw='{"status":"done"}'),409),
]
def sig(r): return (r[0], r[1])
out=[]; same=0
for name,m,p,kw,exp in CASES:
    rl=call('L',m,p,**kw); re_=call('E',m,p,**kw)
    ok = sig(rl)==sig(re_) and (exp is None or rl[0]==exp)
    same+=ok
    out.append(f"{'OK  ' if ok else 'DIFF'} {name:62s} L={rl[0]} E={re_[0]} ct={rl[1].split('/')[-1]}/{re_[1].split('/')[-1]}"+("" if exp is None else f" expected={exp}"))
print("\n".join(out)); print(f"== {same}/{len(CASES)} identical on (status, content-type) and equal to the documented precedence")
