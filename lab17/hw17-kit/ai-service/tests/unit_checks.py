"""Offline checks (no server): TinyNB, strict output contract, title rule, key validation. usage: python tests/unit_checks.py   (exit 1 on any FAIL)
Runs with a throw-away random key; nothing is printed that is secret."""
import json, os, secrets, subprocess, sys
HERE = os.path.dirname(os.path.abspath(__file__)); ROOT = os.path.join(HERE, "..")
os.environ["AI_SERVICE_KEY"] = secrets.token_urlsafe(32); os.environ["LOG_FILE"] = os.path.join("logs", "unit_checks.log"); os.chdir(ROOT); sys.path.insert(0, ROOT)
import tinynb
from pydantic import ValidationError
from app import SuggestIn, SuggestOut, VERSION, MODEL
bad = 0
def check(name, ok, extra=""):
    global bad; bad += (not ok); print(("PASS " if ok else "FAIL ") + name, extra)

print("== 1. TinyNB vs tests/expected.json")
exp = json.load(open(os.path.join(HERE, "expected.json"), encoding="utf-8")); m = tinynb.train(tinynb.load_rows(os.path.join(ROOT, "data", "train.csv")))
check("model_version equals expected", tinynb.version(m) == exp["model_version"], tinynb.version(m))
for t, e in exp["cases"].items():
    c, s = tinynb.predict(m, t); ok = c == e["category"] and all(round(s[k], 4) == round(e["scores"][k], 4) for k in tinynb.CLASSES)
    check(f"expected {t!r}", ok, f"{c} {s[c]}")
print("== 2. retrain x3 identical"); same = all(tinynb.version(tinynb.train(tinynb.load_rows(os.path.join(ROOT, "data", "train.csv")))) == tinynb.version(m) for _ in range(3)); check("3 retrainings give the same model_version", same)
print("== 3. closed vocabulary: likelihoods over V sum to 1 per class"); vocab = set().union(*m["cnt"].values())
sums = {c: sum((m["cnt"][c].get(g, 0) + 1) / (m["tot"][c] + m["V"]) for g in vocab) for c in tinynb.CLASSES}
check("sum = 1 for every class", all(abs(v - 1) < 1e-9 for v in sums.values()), {c: round(v, 12) for c, v in sums.items()})
pri = {c: round(m["cls"][c] / sum(m["cls"].values()), 4) for c in tinynb.CLASSES}; z = tinynb.predict(m, "☃☃☃ ☂☂☂")   # symbols that no training title contains
check("all-unknown text (no n-gram in the vocabulary) -> prior only", z[1] == pri, str(z))

print("== 4. strict SuggestOut: 22 cases")
good = {"category": "test", "confidence": 0.8437, "scores": {"design": 0.0, "code": 0.1442, "test": 0.8437, "docs": 0.0121}, "model_version": VERSION, "needs_review": False}
def mut(**kw):
    d = json.loads(json.dumps(good))
    for k, v in kw.items():
        if k.startswith("scores."): d["scores"][k[7:]] = v
        else: d[k] = v
    return d
tie = {"design": 0.25, "code": 0.25, "test": 0.25, "docs": 0.25}
CASES = [("good", good, True), ("score as string", mut(**{"scores.test": "0.8437"}), False), ("confidence as string", mut(confidence="0.8437"), False),
 ("score > 1", mut(**{"scores.test": 1.5, "confidence": 1.5}), False), ("score negative", mut(**{"scores.docs": -0.1}), False),
 ("score NaN", mut(**{"scores.docs": float("nan")}), False), ("score Infinity", mut(**{"scores.docs": float("inf")}), False),
 ("sum != 1", mut(**{"scores.test": 0.7437, "confidence": 0.7437}), False), ("category not the max", mut(category="code"), False),
 ("confidence != score of category", mut(confidence=0.5), False), ("needs_review 'false'", mut(needs_review="false"), False),
 ("needs_review 0", mut(needs_review=0), False), ("needs_review null", mut(needs_review=None), False), ("model_version wrong", mut(model_version="v1"), False),
 ("model_version uppercase", mut(model_version="tinynb-ABCDEF12"), False), ("missing score key", {**good, "scores": {k: v for k, v in good["scores"].items() if k != "docs"}}, False),
 ("extra score key", {**good, "scores": {**good["scores"], "other": 0.0}}, False), ("extra top-level key", {**good, "debug": 1}, False),
 ("unknown category", mut(category="bug"), False), ("tie x4 -> design", {"category": "design", "confidence": 0.25, "scores": tie, "model_version": VERSION, "needs_review": True}, True),
 ("tie x4 but docs", {"category": "docs", "confidence": 0.25, "scores": tie, "model_version": VERSION, "needs_review": True}, False)]
for n, d, ok in CASES:
    try: SuggestOut.model_validate(d); got = True
    except ValidationError: got = False
    check(n, got == ok, f"accepted={got}")
try: SuggestOut.model_validate_json(json.dumps(good).replace('"confidence": 0.8437', '"confidence": "0.8437"')); check("strict JSON: numeric string rejected", False)
except ValidationError: check("strict JSON: numeric string rejected", True)

print("== 5. title rule: 19 cases (same list as the Express and Laravel sides)")
NB, IDEO = " ", "　"
TC = [("99 ASCII", "a" * 99, 1), ("100 ASCII", "b" * 100, 1), ("101 ASCII", "c" * 101, 0), ("100 emoji", "😀" * 100, 1), ("101 emoji", "😁" * 101, 0),
 ("50 x กิ", "กิ" * 50, 1), ("51 x กี", "กี" * 51, 0), ("NBSP around", NB + "d" + NB, 1), ("100 e padded NBSP", NB + "e" * 100 + NB, 1), ("ideographic space around", IDEO + "f" + IDEO, 1),
 ("U+0085 around", "\u0085g\u0085", 1), ("ASCII spaces only", "   ", 0), ("NBSP only", NB * 3, 0), ("ZWSP only", "​", 0), ("BOM only", "﻿", 0), ("soft hyphen only", "­", 0),
 ("ZWSP inside", "h​i", 1), ("empty", "", 0), ("100 j + 3 spaces", "j" * 100 + "   ", 1)]
for n, t, ok in TC:
    try: SuggestIn.model_validate({"title": t}); got = 1
    except ValidationError: got = 0
    check(n, got == ok, f"accepted={bool(got)}")

print("== 6. key validation: 8 rejected, 2 accepted")
badk = ["has space 1234567890abcdef", "punct!@#$%^&*()_+1234567", "short-key", "change-me", "ก" * 20, "a" * 129, "tab\there0123456789abcdef", ""]
goodk = ["a-valid_key-0123456789abcdef", secrets.token_urlsafe(32)]
for k in badk + goodk:
    env = {**os.environ, "AI_SERVICE_KEY": k, "LOG_FILE": os.path.join("logs", "key_check.log"), "PYTHONUTF8": "1"}
    r = subprocess.run([sys.executable, "-I", "-c", "import sys; sys.path.insert(0, '.'); import app; print('STARTED')"], env=env, capture_output=True, text=True, encoding="utf-8", cwd=ROOT)
    started = "STARTED" in r.stdout
    label = repr(k[:12]) + "..." if k in badk else "<random token_urlsafe(32)>" if len(k) == 43 else "<valid key>"
    check(f"key {label} ({len(k)} chars) {'accepted' if started else 'refused'}", started == (k in goodk))
print("FAILED CHECKS:", bad); sys.exit(1 if bad else 0)
