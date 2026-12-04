"""Lab 20 ขั้น 17 [เสริม]: เทสต์ถดถอยของสัญญา error สามเงื่อนไขแยกกัน (JSON ผิดรูป 400 / ข้อมูลผิด schema 422 / Content-Type 415) + Allow ของ 405
รัน: python -m pytest   (จากโฟลเดอร์ fastapi; ต้อง pip install -r requirements-dev.txt)"""
import json
from pathlib import Path

import pytest
from fastapi.testclient import TestClient

import main

TOKENS = json.loads((Path(main.__file__).parent / "data" / "tokens.json").read_text("utf-8"))
ADMIN = next(k for k, v in TOKENS.items() if v["name"] == "tokenAdmin")
H = {"Authorization": f"Bearer {ADMIN}"}


@pytest.fixture
def client():
    return TestClient(main.app)


def test_malformed_json_is_400(client):
    r = client.post("/api/v1/tasks", content="{ไม่ใช่ json", headers={**H, "Content-Type": "application/json"})
    assert r.status_code == 400
    assert r.headers["content-type"].startswith("application/problem+json")


def test_valid_json_with_wrong_schema_stays_422(client):
    r = client.post("/api/v1/tasks", json={"project_id": 1, "title": ""}, headers=H)
    assert r.status_code == 422
    assert "title" in r.json()["errors"]


def test_non_json_content_type_is_415(client):
    r = client.post("/api/v1/tasks", content='{"project_id":1,"title":"x"}', headers={**H, "Content-Type": "text/plain"})
    assert r.status_code == 415


def test_405_lists_every_method_of_the_path(client):
    r = client.put("/api/v1/tasks/1", json={}, headers=H)
    assert r.status_code == 405
    allow = {m.strip() for m in r.headers["allow"].split(",")}
    assert {"GET", "PATCH", "DELETE"} <= allow
