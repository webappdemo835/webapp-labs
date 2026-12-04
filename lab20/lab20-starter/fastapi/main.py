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
@app.exception_handler(HTTPException)
async def _h(r: Request, e: HTTPException): return problem(r, e.status_code, None, None, e.headers)
@app.exception_handler(RequestValidationError)
async def _v(r: Request, e: RequestValidationError):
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
    # TODO(ขั้น 14a): need(ctx, "tasks:read") แล้วกรอง status + แบ่งหน้า (page, per_page) คืน {"data","links","meta"} ตามสัญญา (ดู Laravel/Express เทียบ)
    raise Problem(501, "TODO ขั้น 14a: GET /api/v1/tasks ยังไม่ได้เติม")

@app.get("/api/v1/tasks/{id}")
def show(id: str, ctx: Ctx):
    need(ctx, "tasks:read"); return {"data": find(id)}

@app.post("/api/v1/tasks", status_code=201)
def create(body: TaskIn, request: Request, response: Response, ctx: Ctx):
    # TODO(ขั้น 14b): need(ctx, "tasks:write"), ตรวจ role, ชื่อซ้ำในโปรเจกต์ → 422, สร้างงาน status=todo, header Location, คืน 201 {"data": ...}
    raise Problem(501, "TODO ขั้น 14b: POST /api/v1/tasks ยังไม่ได้เติม")

@app.patch("/api/v1/tasks/{id}")
def patch(id: str, body: TaskPatch, ctx: Ctx):
    # TODO(ขั้น 14c): need(ctx, "tasks:write"), หา task, Policy (admin หรือ member ที่เป็นผู้รับผิดชอบ), เปลี่ยนสถานะได้ทีละขั้น (NEXT) ไม่งั้น 409, อัปเดตฟิลด์ที่ส่งมา
    raise Problem(501, "TODO ขั้น 14c: PATCH /api/v1/tasks/{id} ยังไม่ได้เติม")

@app.delete("/api/v1/tasks/{id}", status_code=204)
def delete(id: str, ctx: Ctx):
    need(ctx, "tasks:write"); t = find(id)
    if ctx["user"]["role"] != "admin": raise Problem(403, "บัญชีนี้ไม่มีสิทธิ์ทำรายการนี้")
    db["tasks"].remove(t); return Response(status_code=204)
