"""TinyNB (teacher-written; do not edit): character n-gram multinomial Naive Bayes. Pure Python, deterministic. Every modelling decision is pinned here.
 - input text = the title only (no description field in the contract)
 - normalise: Unicode NFC -> strip -> lower() -> collapse runs of whitespace to one space; empty after that -> ValueError
 - features: pad one space on both sides, then ALL character 2-grams and 3-grams (code points), counted with repeats
 - class order is fixed: design, code, test, docs (used for iteration, output order and tie-break)
 - prior  P(c) = rows_c / rows;  likelihood = (count_c(g) + 1) / (total_c + V), V = distinct n-grams in the whole training set
 - an n-gram that appears nowhere in the training set (not in the vocabulary V) is IGNORED: V is a closed vocabulary, so every class's
   likelihoods sum to 1 over V (denominator total_c + V); an n-gram in V with count 0 for a class still gets (0+1)/(total_c+V)
 - if NO n-gram of the text is in V, the score is the prior alone (softmax of log P(c)); the tie rule below still applies
 - posterior = softmax of log scores with max subtracted (numerically stable); each score rounded to 4 decimals
 - category = highest ROUNDED score, a tie goes to the class that comes first in the fixed order; confidence = scores[category]
"""
import csv, hashlib, json, math, re, unicodedata
from collections import Counter
CLASSES = ("design", "code", "test", "docs")
def normalize(s):
    return re.sub(r"\s+", " ", unicodedata.normalize("NFC", s).strip().lower())
def grams(s):
    t = normalize(s)
    if not t: raise ValueError("empty text after normalisation")
    t = f" {t} "
    return [t[i:i + n] for n in (2, 3) for i in range(len(t) - n + 1)]
def train(rows):
    cnt = {c: Counter() for c in CLASSES}; cls = Counter(); vocab = set()
    for title, c in rows:
        cls[c] += 1
        for g in grams(title): cnt[c][g] += 1; vocab.add(g)
    return {"cls": {c: cls[c] for c in CLASSES}, "cnt": {c: dict(cnt[c]) for c in CLASSES},
            "tot": {c: sum(cnt[c].values()) for c in CLASSES}, "V": len(vocab)}
def predict(m, title):
    n = sum(m["cls"].values()); vocab = set().union(*m["cnt"].values()); gs = [g for g in grams(title) if g in vocab]; lp = {}
    for c in CLASSES:
        s = math.log(m["cls"][c] / n)
        for g in gs: s += math.log((m["cnt"][c].get(g, 0) + 1) / (m["tot"][c] + m["V"]))
        lp[c] = s
    mx = max(lp.values()); ex = {c: math.exp(lp[c] - mx) for c in CLASSES}; z = sum(ex.values())
    scores = {c: round(ex[c] / z, 4) for c in CLASSES}
    best = max(CLASSES, key=lambda c: (scores[c], -CLASSES.index(c)))
    return best, scores
def load_rows(path):
    with open(path, encoding="utf-8", newline="") as f: return [(r["title"], r["category"]) for r in csv.DictReader(f)]
def version(m): return "tinynb-" + hashlib.sha256(json.dumps(m, sort_keys=True, ensure_ascii=False).encode("utf-8")).hexdigest()[:8]
