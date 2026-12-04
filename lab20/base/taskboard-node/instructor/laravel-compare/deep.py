# deep.py — เทียบค่าและชนิดของฟิลด์ซ้อน, links, และ PATCH ที่ถูกปฏิเสธต้องไม่เปลี่ยนข้อมูล (รวม updated_at)
from common import *
import json, re
def norm(j):
    s=json.dumps(j,ensure_ascii=False,sort_keys=True)
    s=re.sub(r'http://127\.0\.0\.1:\d+','HOST',s); s=re.sub(r'\d{4}-\d\d-\d\dT[\d:+\-.]+Z?','TS',s); return json.loads(s)
def types(j):
    if isinstance(j,dict): return {k:types(v) for k,v in sorted(j.items()) if k!='instance'}
    if isinstance(j,list): return [types(x) for x in j]
    return type(j).__name__
res=[]
def cmp(name,m,p,**kw):
    l=call('L',m,p,**kw); e=call('E',m,p,**kw)
    nl,ne=norm(l[2]),norm(e[2])
    drop=lambda x:{k:v for k,v in x.items() if k not in('instance','detail','id')} if isinstance(x,dict) else x
    t=types(l[2])==types(e[2]) if l[2] is not None else None
    # values: for data bodies compare everything except meta.links (Laravel only) ; for errors compare errors field names
    def core(n):
        if not isinstance(n,dict): return n
        n=dict(n)
        if 'meta' in n: n['meta']={k:v for k,v in n['meta'].items() if k not in ('links','path')}
        n.pop('instance',None); n.pop('detail',None)
        if 'errors' in n: n['errors']=sorted(n['errors'])
        if 'data' in n and isinstance(n['data'],dict): n['data']={k:v for k,v in n['data'].items() if k not in('id',)}
        return n
    same_vals = core(nl)==core(ne)
    # nested types, ignoring meta.links which is Laravel-only
    def tcore(j):
        t=types(j) if j is not None else None
        if isinstance(t,dict) and 'meta' in t and isinstance(t['meta'],dict): [t['meta'].pop(x,None) for x in ('links','path')]
        if isinstance(t,dict): t.pop('detail',None); 
        if isinstance(t,dict) and 'errors' in t: t['errors']=sorted(t['errors']) if isinstance(t['errors'],dict) else t['errors']
        return t
    st=tcore(l[2])==tcore(e[2])
    res.append(f"{'OK  ' if (l[0]==e[0] and st and same_vals) else 'DIFF'} {name:55s} status L/E={l[0]}/{e[0]} nested_types_same={st} values_same={same_vals}")
    return l,e
cmp('list default','GET','/api/v1/tasks')
cmp('list per_page=3 page=2','GET','/api/v1/tasks?per_page=3&page=2')
cmp('list status=todo per_page=2 page=2','GET','/api/v1/tasks?status=todo&per_page=2&page=2')
cmp('list page beyond last','GET','/api/v1/tasks?page=9')
cmp('task 1','GET','/api/v1/tasks/1')
cmp('task 10 (assignee/due null)','GET','/api/v1/tasks/10')
cmp('422 per_page=0','GET','/api/v1/tasks?per_page=0')
cmp('422 title empty POST','POST','/api/v1/tasks',raw='{"project_id":1,"title":""}')
cmp('POST ok (201 body shape)','POST','/api/v1/tasks',raw='{"project_id":2,"title":"deep ok","due_date":"2026-12-24"}')
# links values (path+query)
l=call('L','GET','/api/v1/tasks?status=todo&per_page=2&page=2')[2]; e=call('E','GET','/api/v1/tasks?status=todo&per_page=2&page=2')[2]
res.append(f"{'OK  ' if norm(l['links'])==norm(e['links']) else 'DIFF'} links values equal after host normalisation: {norm(e['links'])}")
# rejected PATCH leaves every field unchanged
def snap(side,i): return call(side,'GET',f'/api/v1/tasks/{i}')[2]['data']
for side in 'LE':
    pre5=snap(side,5); pre3=snap(side,3)
    rej=[('mem','/api/v1/tasks/5','{"title":"zz changed","status":"done"}',409),
         ('mem','/api/v1/tasks/5','{"title":"zz changed","zzz":1}',422),
         ('mem','/api/v1/tasks/5','{"title":"zz changed","due_date":"2100-01-01"}',422),
         ('mem','/api/v1/tasks/5','{"title":"zz changed","assignee_id":99}',422),
         ('mem','/api/v1/tasks/5','{"title":',400),
         ('mem','/api/v1/tasks/3','{"title":"zz changed"}',403)]
    codes=[call(side,'PATCH',p,who=w,raw=b)[0] for w,p,b,_ in rej]
    post5=snap(side,5); post3=snap(side,3)
    res.append(f"{'OK  ' if (codes==[x[3] for x in rej] and pre5==post5 and pre3==post3) else 'DIFF'} rejected PATCH leaves task unchanged ({'Laravel' if side=='L' else 'Express'}): codes={codes} unchanged(5,3)={pre5==post5 and pre3==post3} (updated_at too)")
print("\n".join(res))
