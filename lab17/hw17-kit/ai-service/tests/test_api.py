"""[เสริม] pytest + TestClient. Needs: python -m pip install pytest   (TestClient needs httpx2, already in the pinned requirements)."""
import os, secrets, sys
os.environ.setdefault("AI_SERVICE_KEY", secrets.token_urlsafe(32)); os.environ.setdefault("LOG_FILE", "logs/pytest.log")
sys.path.insert(0, os.path.join(os.path.dirname(__file__), ".."))
from fastapi.testclient import TestClient
from app import app
c = TestClient(app); H = {"Authorization": "Bearer " + os.environ["AI_SERVICE_KEY"]}

def test_healthz(): assert c.get("/healthz").json() == {"ok": True}
def test_suggest_ok():
    r = c.post("/v1/suggestions", json={"title": "ออกแบบโลโก้ร้าน"}, headers=H); assert r.status_code == 200 and r.json()["category"] in {"design", "code", "test", "docs"}
def test_401_keeps_www_authenticate():
    r = c.post("/v1/suggestions", json={"title": "x"}); assert r.status_code == 401 and r.headers["www-authenticate"] == "Bearer"
def test_422_has_no_input_echo():
    r = c.post("/v1/suggestions", json={"title": "ok", "secret-name": "SECRET-VALUE"}, headers=H); assert r.status_code == 422 and "SECRET" not in r.text
