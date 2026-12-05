"""HTTP checks against a running ai-service. usage: AI_KEY=<key> python tests/http_checks.py MODE [PORT]
MODE: auth | validation | plain | chaos | boom.   The key comes from the environment variable AI_KEY (never printed)."""
import http.client, json, os, sys
KEY = os.environ["AI_KEY"]; MARK = "PRIVACY-MARKER-7f3a9c"; J = {"Content-Type": "application/json"}
mode = sys.argv[1]; port = int(sys.argv[2]) if len(sys.argv) > 2 else 8100
def call(method, path, headers=None, body=None):
    c = http.client.HTTPConnection("127.0.0.1", port, timeout=30); c.request(method, path, body=body, headers=headers or {})
    r = c.getresponse(); b = r.read().decode("utf-8", "replace"); h = {k.lower(): v for k, v in r.getheaders()}
    try: j = json.loads(b)
    except Exception: j = None
    return r.status, h, j, b
bad = 0
def show(name, r, want=None, extra=""):
    global bad; s, h, j, b = r; ok = want is None or s == want; bad += (not ok)
    print(("PASS " if ok else "FAIL ") + f"{name:46s} -> {s} {h.get('content-type','').split(';')[0]} WWW-Auth={h.get('www-authenticate')} {extra}")
A = {"Authorization": "Bearer " + KEY, **J}
if mode == "auth":
    body = json.dumps({"title": "ออกแบบโลโก้"}).encode()
    for n, h, want in [("no Authorization header", {}, 401), ("scheme Basic", {"Authorization": "Basic abc"}, 401), ("Bearer + empty token", {"Authorization": "Bearer "}, 401),
        ("Thai token (UTF-8 bytes)", {"Authorization": "Bearer " + ("กขคงจฉชซ" * 3).encode("utf-8").decode("latin-1")}, 401),
        ("10,000-char token", {"Authorization": "Bearer " + "a" * 10000}, 401), ("wrong key, same length", {"Authorization": "Bearer " + "x" * len(KEY)}, 401), ("correct key", {"Authorization": "Bearer " + KEY}, 200)]:
        show(n, call("POST", "/v1/suggestions", {**J, **h}, body), want)
    r = call("GET", "/v1/suggestions", A); show("GET /v1/suggestions -> 405 keeps Allow", r, 405, "Allow=" + str(r[1].get("allow")))
if mode == "validation":
    cases = [("title too long + marker", json.dumps({"title": MARK + "x" * 120})), ("extra field + marker value", json.dumps({"title": "ok", "note": MARK})),
             ("extra property NAME with marker", json.dumps({"title": "ok", MARK + "-name": 1})), ("title wrong type (number)", json.dumps({"title": 123})),
             ("title object with marker", json.dumps({"title": {"a": MARK}})), ("blank title", json.dumps({"title": "   "})),
             ("malformed JSON with marker", '{"title": "' + MARK + '", '), ("description field (not in contract)", json.dumps({"title": "ok", "description": MARK})), ("JSON array body", json.dumps([MARK]))]
    allb = ""
    for n, b in cases:
        r = call("POST", "/v1/suggestions", A, b.encode()); show(n, r, 422, "errors=" + json.dumps((r[2] or {}).get("errors"), ensure_ascii=False)[:100]); allb += r[3]
    print(("PASS " if MARK not in allb else "FAIL ") + "marker in any 422 response body:", MARK in allb); bad += MARK in allb
if mode == "plain":
    r = call("POST", "/v1/suggestions", A, json.dumps({"title": MARK + " ออกแบบหน้าจอ"}).encode()); j = r[2] or {}
    show("valid request with marker", r, 200, f"category={j.get('category')} version={j.get('model_version')} marker_in_response={MARK in r[3]}")
    o = call("GET", "/openapi.json")[2]; op = o["paths"]["/v1/suggestions"]["post"]
    print("openapi", o.get("openapi"), "responses:", {k: list(v.get("content", {})) for k, v in op["responses"].items()}, "securitySchemes:", list(o["components"]["securitySchemes"]))
    declared = {k: list(v.get("headers", {})) for k, v in op["responses"].items() if v.get("headers")}
    ok = declared.get("401") == ["WWW-Authenticate"] and declared.get("429") == ["Retry-After"]
    print(("PASS " if ok else "FAIL ") + "openapi declares response headers:", declared); bad += not ok
    show("GET /healthz", call("GET", "/healthz"), 200)
if mode == "chaos":
    r = call("POST", "/v1/suggestions", A, json.dumps({"title": "x"}).encode()); show("chaos " + os.environ.get("CH", "?"), r, None, f"retry-after={r[1].get('retry-after')} body={json.dumps(r[2], ensure_ascii=False)[:120]}")
if mode == "boom":
    r = call("POST", "/_test/boom", A, json.dumps({"title": MARK + "-boom"}).encode()); show("unexpected exception route", r, 500, f"marker_in_response={MARK in r[3]}")
    bad += MARK in r[3]
print("FAILED CHECKS:", bad); sys.exit(1 if bad else 0)
