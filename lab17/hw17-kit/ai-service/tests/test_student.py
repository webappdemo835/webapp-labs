"""STUDENT S1 (criterion 1.1): add the 422 tests of YOUR group here (blank title, 101 characters, extra field). Run: python -m pytest tests/test_student.py"""
import os, secrets, sys
os.environ.setdefault("AI_SERVICE_KEY", secrets.token_urlsafe(32)); os.environ.setdefault("LOG_FILE", "logs/pytest_student.log")
sys.path.insert(0, os.path.join(os.path.dirname(__file__), ".."))
from fastapi.testclient import TestClient
from app import app
c = TestClient(app); H = {"Authorization": "Bearer " + os.environ["AI_SERVICE_KEY"]}

def test_blank_title_is_422():
    assert c.post("/v1/suggestions", json={"title": "   "}, headers=H).status_code == 422
# STUDENT: S1  write test_title_101_chars_is_422 and test_extra_field_is_422 in the same style
# STUDENT: S3  write a test that the same title gives needs_review=True with a high threshold and False with a low one (monkeypatch app.S.needs_review_below)
