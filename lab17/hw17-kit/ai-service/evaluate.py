"""STUDENT S4: evaluation report. usage: python evaluate.py        (writes reports/evaluation.md and reports/evaluation.json)
 - threshold is chosen from the TRAINING data only (leave-one-out), never from data/test.csv
 - test.csv is used once for accuracy + the real mispredictions
 - the challenge cases show what the model does outside the happy path (a confident wrong answer is possible: confidence is not accuracy)"""
import csv, json, os, sys
HERE = os.path.dirname(os.path.abspath(__file__)); sys.path.insert(0, HERE)
import tinynb
from pydantic import ValidationError
from schemas import SuggestIn
TARGET_ACCURACY = 0.90   # STUDENT: S3  rule: smallest threshold whose "accepted" predictions (confidence >= t) are right at least this often in leave-one-out on the training data
train = tinynb.load_rows(os.path.join(HERE, "data", "train.csv")); test = tinynb.load_rows(os.path.join(HERE, "data", "test.csv"))
assert not ({tinynb.normalize(t) for t, _ in train} & {tinynb.normalize(t) for t, _ in test}), "a test title also appears in the training set"
_g = lambda s: {s[i:i + 3] for i in range(len(s) - 2)}
near = max(len(_g(a) & _g(b)) / len(_g(a) | _g(b)) for a, _ in test for b, _ in train)
assert near < 0.8, f"a test title is almost the same as a training title (trigram Jaccard {near:.2f})"
loo = []
for i, (t, c) in enumerate(train):
    p, s = tinynb.predict(tinynb.train(train[:i] + train[i + 1:]), t); loo.append((p == c, s[p]))
grid = [round(0.5 + 0.05 * k, 2) for k in range(10)]
rows = []
for th in grid:
    acc = [ok for ok, conf in loo if conf >= th]; rows.append({"threshold": th, "accepted": len(acc), "accuracy_of_accepted": round(sum(acc) / len(acc), 4) if acc else None})
hit = next((r["threshold"] for r in rows if r["accepted"] and r["accuracy_of_accepted"] >= TARGET_ACCURACY), None)
chosen = hit if hit is not None else grid[-1]   # no threshold reaches the target: fall back to the top of the grid and say so in the report
m = tinynb.train(train); version = tinynb.version(m)
res = [(t, c) + tinynb.predict(m, t) for t, c in test]
correct = sum(c == p for _, c, p, _ in res)
wrong = [(t, c, p, s[p]) for t, c, p, s in res if c != p]; wrong.sort(key=lambda x: -x[3])
per = {c: [sum(1 for _, g, p, _ in res if g == c and p == c), sum(1 for _, g, _, _ in res if g == c)] for c in tinynb.CLASSES}
CH = [("(empty)", ""), ("gibberish", "zzz qqq"), ("out of domain", "ซื้อกาแฟที่ร้านหน้าปากซอย"), ("ambiguous", "ทบทวนงานของวันนี้"), ("Thai-English mix", "fix bug หน้า login"), ("English only", "write unit tests for login")]
chal = []
for label, t in CH:
    try: SuggestIn.model_validate({"title": t})
    except ValidationError: chal.append({"case": label, "title": t, "result": "HTTP 422 (rejected before the model)"}); continue
    p, s = tinynb.predict(m, t); chal.append({"case": label, "title": t, "category": p, "confidence": s[p], "needs_review": s[p] < chosen})
out = {"model_version": version, "train_rows": len(train), "test_rows": len(test), "accuracy": round(correct / len(test), 4), "per_category_correct": per,
       "max_trigram_jaccard_test_vs_train": round(near, 2), "threshold_chosen": chosen, "threshold_rule": f"smallest t with accuracy_of_accepted >= {TARGET_ACCURACY} in leave-one-out on the training set", "threshold_table": rows,
       "top_mispredictions": [{"title": t, "expected": c, "predicted": p, "confidence": s} for t, c, p, s in wrong[:3]], "mispredictions_total": len(wrong), "challenge_cases": chal}
os.makedirs(os.path.join(HERE, "reports"), exist_ok=True)
json.dump(out, open(os.path.join(HERE, "reports", "evaluation.json"), "w", encoding="utf-8"), ensure_ascii=False, indent=1, sort_keys=True)
L = [f"# Evaluation report ({version})", "", f"- training rows {len(train)}, test rows {len(test)} (separate file, no title in both; most similar test/train pair: trigram Jaccard {near:.2f})", f"- accuracy on the test set: {correct}/{len(test)} = {out['accuracy']}",
     "- per category (correct/total): " + ", ".join(f"{c} {a}/{b}" for c, (a, b) in per.items()), "", f"## Threshold (needs_review when confidence < t)", f"- rule: {out['threshold_rule']}", f"- chosen: {chosen}" + ("" if hit is not None else f" (no threshold reached {TARGET_ACCURACY}: fallback to the top of the grid; see the flagged and escaped counts below, confidence separates right from wrong answers poorly on this data)"), "", "| t | accepted | accuracy of accepted |", "|---|---|---|"]
L += [f"| {r['threshold']} | {r['accepted']} | {r['accuracy_of_accepted']} |" for r in rows]
flagged = sum(1 for _, _, p, sc in res if sc[p] < chosen); escaped = sum(1 for _, c, p, sc in res if c != p and sc[p] >= chosen)
L += ["", f"## Review threshold on the test set", f"- flagged needs_review: {flagged}/{len(test)}; wrong answers not flagged (escape review): {escaped}/{len(wrong)}"]
L += ["", "## Mispredictions on the test set (at most 3, highest confidence first)"]
L += [f"- {t!r}: expected {c}, predicted {p} (confidence {s})" for t, c, p, s in wrong[:3]] if wrong else ["- none: every test row was predicted correctly (report this honestly; it does not prove the model is good: see limits)"]
L += ["", "## Challenge cases", "| case | title | result |", "|---|---|---|"]
L += [f"| {c['case']} | {c['title']!r} | " + (c.get('result') or f"{c['category']} {c['confidence']} needs_review={c['needs_review']}") + " |" for c in chal]
L += ["", "## Limits", "- TinyNB always answers, even for text it has never seen; confidence is not the probability of being right.", "- a human must confirm every suggestion."]
open(os.path.join(HERE, "reports", "evaluation.md"), "w", encoding="utf-8").write("\n".join(L) + "\n")
print("\n".join(L))
