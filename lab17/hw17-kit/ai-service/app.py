r"""ai-service: Inference Endpoint POST /v1/suggestions (FastAPI + Pydantic v2 + TinyNB).
Run (Windows, no activation needed):  .\.venv\Scripts\python.exe -m uvicorn app:app --host 127.0.0.1 --port 8100 --no-access-log
Places the student must make their own are marked  # STUDENT: S1..S4  (see README)."""
import asyncio, json, logging, os, secrets, time, uuid
from fastapi import Depends, FastAPI, Request
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse
from fastapi.security import HTTPAuthorizationCredentials, HTTPBearer
from starlette.exceptions import HTTPException as StarletteHTTPException

import tinynb
from schemas import Problem, Scores, SuggestIn, SuggestOut
from settings import load_settings

S = load_settings()
KEY = S.ai_service_key.encode("utf-8")
HERE = os.path.dirname(os.path.abspath(__file__))

os.makedirs(os.path.dirname(S.log_file) or ".", exist_ok=True)
LOG = logging.getLogger("ai")
LOG.setLevel(logging.INFO)
LOG.propagate = False
LOG.addHandler(logging.FileHandler(S.log_file, encoding="utf-8"))

# STUDENT: S2  train on the data of YOUR group (data/train.csv, >= 40 rows, every category >= 8) -- the starter file is synthetic
MODEL = tinynb.train(tinynb.load_rows(os.path.join(HERE, S.train_csv)))
VERSION = tinynb.version(MODEL)

VAL_TYPE = "https://example.com/problems/validation-error"


def problem(status, title, detail=None, headers=None, extra=None):
    body = {"type": VAL_TYPE if status == 422 else "about:blank", "title": title, "status": status,
            **({"detail": detail} if detail else {}), **(extra or {})}
    return JSONResponse(body, status, headers=headers, media_type="application/problem+json")


PROB = {"content": {"application/problem+json": {"schema": Problem.model_json_schema()}}}   # handlers do not change OpenAPI: declare it
PROB_401 = {**PROB, "headers": {"WWW-Authenticate": {"description": "Bearer", "schema": {"type": "string"}}}}   # headers are declared too, otherwise /openapi.json hides them
PROB_429 = {**PROB, "headers": {"Retry-After": {"description": "seconds to wait before retrying", "schema": {"type": "integer"}}}}
app = FastAPI(title="Taskboard AI Service", version="1.1.0", debug=False)   # debug=False: Starlette debug mode would return tracebacks
bearer = HTTPBearer(auto_error=False)   # registers the "HTTPBearer" security scheme in /openapi.json (the Authorize button of /docs)
CATEGORY_OF = {400: "bad_request", 401: "auth", 404: "not_found", 405: "method", 422: "validation", 429: "rate_limited", 500: "internal"}


@app.middleware("http")
async def access_log(request: Request, call_next):
    rid = uuid.uuid4().hex[:12]
    t0 = time.perf_counter()
    exc_type = None
    try:
        response = await call_next(request)
    except Exception as e:   # the ONLY place unexpected errors are caught: Starlette's ServerErrorMiddleware would re-raise and Uvicorn would print the exception text
        exc_type = type(e).__name__   # class name only -- never str(e), args, traceback or request data
        response = problem(500, "Internal Server Error", "เกิดข้อผิดพลาดภายในระบบ")
    status = response.status_code
    response.headers["X-Request-ID"] = rid
    route = getattr(request.scope.get("route"), "path", "unmatched")   # route TEMPLATE; never the query string, body or Authorization
    LOG.info(json.dumps({"request_id": rid, "method": request.method, "route": route, "status": status,
                         "latency_ms": round((time.perf_counter() - t0) * 1000),
                         "error_category": CATEGORY_OF.get(status, "none" if status < 400 else "other"), "attempts": 1,
                         **({"exc_type": exc_type} if exc_type else {})}))
    return response


@app.exception_handler(StarletteHTTPException)
async def http_exc(request, exc):   # keeps exc.headers (WWW-Authenticate / Allow / Retry-After)
    detail = exc.detail if isinstance(exc.detail, str) and exc.status_code < 500 else None
    return problem(exc.status_code, {401: "Unauthorized", 404: "Not Found", 405: "Method Not Allowed", 429: "Too Many Requests"}.get(exc.status_code, "Error"),
                   detail, headers=exc.headers)


# Allow-listed 422: field names come from OUR schema only; messages are fixed per error type. Never copy loc/msg/ctx/input from the library
# (loc can contain a client-chosen property name; msg/ctx/input can contain submitted values).
FIELD_ALLOW = {"title"}
MSG_BY_TYPE = {"missing": "ต้องระบุชื่องาน", "string_type": "ชื่องานต้องเป็นข้อความ", "string_too_short": "ชื่องานต้องไม่ว่าง",
               "string_too_long": "ชื่องานยาวเกิน 100 ตัวอักษร", "too_short": "ชื่องานต้องไม่ว่าง", "too_long": "ชื่องานยาวเกิน 100 ตัวอักษร",
               "extra_forbidden": "มีฟิลด์ที่ไม่รู้จัก", "json_invalid": "รูปแบบ JSON ไม่ถูกต้อง",
               "model_attributes_type": "ต้องส่งเป็นอ็อบเจกต์ JSON", "dict_type": "ต้องส่งเป็นอ็อบเจกต์ JSON"}


@app.exception_handler(RequestValidationError)
async def val_exc(request, exc):
    errors = {}
    for e in exc.errors():
        loc = e.get("loc", ())
        field = loc[1] if len(loc) > 1 and loc[1] in FIELD_ALLOW and e.get("type") != "extra_forbidden" else "body"
        msg = MSG_BY_TYPE.get(e.get("type"), "ข้อมูลไม่ถูกต้อง")
        if msg not in errors.setdefault(field, []):
            errors[field].append(msg)
    return problem(422, "ข้อมูลไม่ผ่านการตรวจสอบ", extra={"errors": errors})


def auth(cred: HTTPAuthorizationCredentials | None = Depends(bearer)):
    ok = False
    if cred is not None:
        try:
            ok = secrets.compare_digest(cred.credentials.encode("utf-8"), KEY)   # bytes: a str with Thai letters would raise TypeError (= 500)
        except UnicodeEncodeError:
            ok = False
    if not ok:
        raise StarletteHTTPException(401, "ต้องส่งคีย์บริการที่ถูกต้องใน header Authorization: Bearer", headers={"WWW-Authenticate": "Bearer"})


@app.get("/healthz")
async def healthz():
    return {"ok": True}


@app.post("/v1/suggestions", response_model=SuggestOut, dependencies=[Depends(auth)],
          responses={401: PROB_401, 422: PROB, 429: PROB_429, 500: PROB})
async def suggest(body: SuggestIn):   # STUDENT: S1  SuggestIn/SuggestOut stay strict (schemas.py); add your own 422 tests (tests/test_student.py)
    if S.ai_chaos.startswith("slow:"):
        await asyncio.sleep(int(S.ai_chaos[5:]))
    if S.ai_chaos == "error500":
        return problem(500, "Internal Server Error")
    if S.ai_chaos == "rate429":
        return problem(429, "Too Many Requests", headers={"Retry-After": "7"})
    if S.ai_chaos == "bad_json":
        return JSONResponse({"unexpected": True})
    category, scores = tinynb.predict(MODEL, body.title)
    # STUDENT: S3  threshold from settings (NEEDS_REVIEW_BELOW); choose it from train/validation data, not from the test set
    return SuggestOut(category=category, confidence=scores[category], scores=Scores(**scores), model_version=VERSION,
                      needs_review=scores[category] < S.needs_review_below)


if S.expose_test_routes == "1":   # APP_ENV=local only: an unexpected exception whose text contains the submitted title -- must never reach a response or log
    @app.post("/_test/boom", dependencies=[Depends(auth)])
    async def boom(body: SuggestIn):
        raise RuntimeError("boom with submitted data: " + body.title)
