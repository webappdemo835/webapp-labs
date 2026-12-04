"""ต้นแบบ FastAPI ของ Lab 20: สัญญา /api/v1/tasks เดียวกับ Laravel และ Express (ข้อมูลในหน่วยความจำ)"""
import json, copy
from datetime import datetime, timezone
from pathlib import Path
from typing import Annotated, Literal
from fastapi import Depends, FastAPI, Query, Request, Response
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse
from pydantic import BaseModel, ConfigDict, Field, field_validator
from starlette.exceptions import HTTPException

D = Path(__file__).parent / "data"
SEED, TOKENS = json.loads((D / "seed.json").read_text("utf-8")), json.loads((D / "tokens.json").read_text("utf-8"))
db = copy.deepcopy(SEED)
NEXT = {"todo": "doing", "doing": "done"}
app = FastAPI(title="taskboard-fastapi", redoc_url=None)  # /docs (Swagger UI) และ /openapi.json มีในตัว

@app.middleware("http")
async def require_json(request: Request, call_next):
    # N10: 415 เฉพาะคำขอที่มีเนื้อหาแต่ Content-Type ไม่ใช่ JSON (ไม่แตะ 422 ของ schema)
    if request.method in ("POST", "PATCH") and await request.body():  # มีเนื้อหา = เนื้อหาที่ถอดรหัสแล้วไม่ว่าง (chunked ว่าง และ HTTP/2 ที่ไม่มี Content-Length ก็ตัดสินถูก)
        if not request.headers.get("content-type", "").split(";")[0].strip().lower() == "application/json":
            return problem(request, 415, "ต้องส่ง Content-Type: application/json")
    return await call_next(request)

@app.middleware("http")
async def security_headers(request: Request, call_next):
    r = await call_next(request)
    r.headers.update({"X-Content-Type-Options": "nosniff", "X-Frame-Options": "DENY", "Referrer-Policy": "strict-origin-when-cross-origin"})
    if request.url.path.startswith("/api/"):  # CSP เข้มใช้กับ API เท่านั้น: หน้า /docs โหลดสคริปต์ Swagger UI จาก CDN ภายนอก
        r.headers["Content-Security-Policy"] = "default-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'"
    return r

class Problem(Exception):
    def __init__(self, status, detail=None, extra=None, headers=None):
        self.status, self.detail, self.extra, self.headers = status, detail, extra or {}, headers or {}

def problem(request, status, detail=None, extra=None, headers=None):
    body = {"type": "about:blank", "title": {400: "Bad Request", 401: "Unauthorized", 403: "Forbidden", 404: "Not Found",
            405: "Method Not Allowed", 409: "Conflict", 415: "Unsupported Media Type", 422: "Unprocessable Content", 501: "Not Implemented"}.get(status, "Error"),
            "status": status, **({"detail": detail} if detail else {}), "instance": request.url.path, **(extra or {})}
    return JSONResponse(body, status, headers, media_type="application/problem+json")

@app.exception_handler(Problem)
async def _p(r: Request, e: Problem): return problem(r, e.status, e.detail, e.extra, e.headers)
def allowed_methods(request: Request) -> str:
    # N9: Starlette ใส่ Allow ตามเส้นทางแรกที่ path ตรง — รวมทุกเมธอดของ path เดียวกันเอง
    ms = {m for rt in request.app.routes if hasattr(rt, "path_regex") and rt.path_regex.match(request.url.path) for m in getattr(rt, "methods", set())}
    return ", ".join(sorted(ms | ({"HEAD"} if "GET" in ms else set())))
@app.exception_handler(HTTPException)
async def _h(r: Request, e: HTTPException):
    h = dict(e.headers or {})
    if e.status_code == 405: h["Allow"] = allowed_methods(r)
    return problem(r, e.status_code, None, None, h)
@app.exception_handler(RequestValidationError)
async def _v(r: Request, e: RequestValidationError):
    # N8: JSON ผิดรูป (parse ไม่ได้) = 400; ข้อมูลผิด schema ของ JSON ที่อ่านได้ = 422 ตามเดิม
    if any(i["type"] == "json_invalid" for i in e.errors()):
        return problem(r, 400, "เนื้อหา JSON ผิดรูปแบบ")
    errors = {}
    for i in e.errors():  # loc = ("body", "title") หรือ ("query", "page")
        errors.setdefault(str(i["loc"][-1]), []).append(i["msg"].removeprefix("Value error, "))
    return problem(r, 422, "มีข้อมูลบางช่องไม่ถูกต้อง", {"errors": errors})

def auth(request: Request):
    h = request.headers.get("authorization", "").split()
    t = TOKENS.get(h[1]) if len(h) == 2 and h[0].lower() == "bearer" else None
    if not t or t.get("state") != "active":
        raise Problem(401, "ต้องส่ง API token ที่ถูกต้องใน header Authorization: Bearer", headers={"WWW-Authenticate": "Bearer"})
    return {"user": next(u for u in db["users"] if u["id"] == t["user_id"]), "abilities": t["abilities"]}
Ctx = Annotated[dict, Depends(auth)]
def need(ctx, ability):
    if ability not in ctx["abilities"]: raise Problem(403, "บัญชีนี้ไม่มีสิทธิ์ทำรายการนี้")
def find(id: str):
    t = next((t for t in db["tasks"] if id.isdigit() and t["id"] == int(id)), None)
    if not t: raise Problem(404, f"ไม่พบงานหมายเลข {id}" if id.isdigit() and int(id) > 0 else None)
    return t

class TaskIn(BaseModel):
    model_config = ConfigDict(extra="forbid")
    project_id: int; title: str; assignee_id: int | None = None; due_date: str | None = None
    @field_validator("title")
    @classmethod
    def _t(cls, v):
        v = v.strip()
        if not v: raise ValueError("ชื่องานต้องไม่ว่าง")
        if len(v) > 100: raise ValueError("ชื่องานยาวเกิน 100 ตัวอักษร")
        return v
class TaskPatch(BaseModel):
    model_config = ConfigDict(extra="forbid")
    title: str | None = None; status: Literal["todo", "doing", "done"] | None = None
    assignee_id: int | None = None; due_date: str | None = None

@app.get("/api/v1/tasks")
def list_tasks(request: Request, ctx: Ctx, status: Literal["todo", "doing", "done"] | None = None, page: Annotated[int, Query(ge=1)] = 1, per_page: Annotated[int, Query(ge=1, le=50)] = 10):
    need(ctx, "tasks:read")
    rows = [t for t in db["tasks"] if status in (None, t["status"])]
    last = max(1, -(-len(rows) // per_page)); sl = rows[(page - 1) * per_page: page * per_page]
    u = lambda p: f"{request.base_url}api/v1/tasks?page={p}"
    return {"data": sl, "links": {"first": u(1), "last": u(last), "prev": u(page - 1) if page > 1 else None, "next": u(page + 1) if page < last else None},
            "meta": {"current_page": page, "from": (page - 1) * per_page + 1 if sl else None, "last_page": last, "per_page": per_page,
                     "to": min(page * per_page, len(rows)) if sl else None, "total": len(rows)}}

@app.get("/api/v1/tasks/{id}")
def show(id: str, ctx: Ctx):
    need(ctx, "tasks:read"); return {"data": find(id)}

@app.post("/api/v1/tasks", status_code=201)
def create(body: TaskIn, request: Request, response: Response, ctx: Ctx):
    need(ctx, "tasks:write")
    if ctx["user"]["role"] not in ("admin", "member"): raise Problem(403, "บัญชีนี้ไม่มีสิทธิ์ทำรายการนี้")
    if any(t["project_id"] == body.project_id and t["title"] == body.title for t in db["tasks"]):
        raise Problem(422, "มีข้อมูลบางช่องไม่ถูกต้อง", {"errors": {"title": ["มีงานชื่อนี้ในโปรเจกต์แล้ว"]}})
    now = datetime.now(timezone.utc).isoformat(timespec="seconds")
    t = {"id": max(x["id"] for x in db["tasks"]) + 1, "project_id": body.project_id, "title": body.title, "status": "todo",
         "assignee_id": body.assignee_id, "due_date": body.due_date, "created_at": now, "updated_at": now}
    db["tasks"].append(t); response.headers["Location"] = f"{request.base_url}api/v1/tasks/{t['id']}"
    return {"data": t}

@app.patch("/api/v1/tasks/{id}")
def patch(id: str, body: TaskPatch, ctx: Ctx):
    need(ctx, "tasks:write"); t = find(id); u = ctx["user"]
    if not (u["role"] == "admin" or (u["role"] == "member" and t["assignee_id"] == u["id"])): raise Problem(403, "บัญชีนี้ไม่มีสิทธิ์ทำรายการนี้")
    ch = body.model_dump(exclude_unset=True)
    if "status" in ch and ch["status"] != t["status"] and NEXT.get(t["status"]) != ch["status"]:
        raise Problem(409, f"เปลี่ยนสถานะจาก {t['status']} เป็น {ch['status']} ไม่ได้ (ต้องทีละขั้น todo → doing → done)", {"type": "https://example.com/problems/invalid-status-transition"})
    t.update(ch, updated_at=datetime.now(timezone.utc).isoformat(timespec="seconds")); return {"data": t}

@app.delete("/api/v1/tasks/{id}", status_code=204)
def delete(id: str, ctx: Ctx):
    need(ctx, "tasks:write"); t = find(id)
    if ctx["user"]["role"] != "admin": raise Problem(403, "บัญชีนี้ไม่มีสิทธิ์ทำรายการนี้")
    db["tasks"].remove(t); return Response(status_code=204)
