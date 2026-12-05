"""title_rules.py - one title rule shared with Laravel 13 (TrimStrings + max:100) and the Express lab. Teacher-written: do not edit.
 1) trim = remove from both ends every code point Laravel 13 Str::trim removes (set measured by a sweep of U+0000..U+10FFFF)
 2) length = number of Unicode code points AFTER trimming (Python len() already counts code points); valid 1..100"""
import re
TRIM_RANGES = [(0x0,0x0),(0x9,0xD),(0x20,0x20),(0x85,0x85),(0xA0,0xA0),(0xAD,0xAD),(0x34F,0x34F),(0x61C,0x61C),(0x115F,0x1160),(0x1680,0x1680),(0x17B4,0x17B5),(0x180E,0x180E),(0x2000,0x200F),(0x2028,0x2029),(0x202F,0x202F),(0x205F,0x2065),(0x206A,0x206F),(0x2800,0x2800),(0x3000,0x3000),(0x3164,0x3164),(0xFEFF,0xFEFF),(0xFFA0,0xFFA0),(0x1D159,0x1D159),(0x1D173,0x1D17A),(0xE0020,0xE0020)]
_cls = "".join(chr(a) if a == b else chr(a) + "-" + chr(b) for a, b in TRIM_RANGES)
_RE = re.compile("^[" + _cls.replace("\\", "\\\\").replace("]", "\\]").replace("^", "\\^") + "]+|[" + _cls.replace("\\", "\\\\").replace("]", "\\]").replace("^", "\\^") + "]+$")
def trim_title(s: str) -> str:
    return _RE.sub("", s)
def is_trimmed(cp: int) -> bool:
    return any(a <= cp <= b for a, b in TRIM_RANGES)
