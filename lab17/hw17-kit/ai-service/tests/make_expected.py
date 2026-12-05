"""Teacher tool: regenerate tests/expected.json from data/train.csv (run after the training data changes). usage: python tests/make_expected.py"""
import json, os, sys
HERE = os.path.dirname(os.path.abspath(__file__)); sys.path.insert(0, os.path.join(HERE, ".."))
import tinynb
INPUTS = ["ออกแบบโลโก้ร้าน", "แก้บั๊กตะกร้าสินค้า", "เขียนเทสต์ตะกร้า", "zzz qqq", "  ออกแบบ   โลโก้ร้าน  ", "ก", "README", "ออกแบบ zzz qqq"]
m = tinynb.train(tinynb.load_rows(os.path.join(HERE, "..", "data", "train.csv")))
out = {}
for t in INPUTS:
    c, s = tinynb.predict(m, t); out[t] = {"category": c, "confidence": s[c], "scores": s}
json.dump({"model_version": tinynb.version(m), "cases": out}, open(os.path.join(HERE, "expected.json"), "w", encoding="utf-8"), ensure_ascii=False, indent=1, sort_keys=True)
print("wrote expected.json", tinynb.version(m), len(out), "cases")
