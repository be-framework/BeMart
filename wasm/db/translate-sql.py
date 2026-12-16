#!/usr/bin/env python3
"""Rewrite BeMart's MySQL queries (var/sql) into SQLite syntax. Usage: translate-sql.py <src-dir> <dst-dir> <db>"""
import re, sqlite3, sys
from pathlib import Path

src, dst, dbpath = Path(sys.argv[1]), Path(sys.argv[2]), sys.argv[3]
dst.mkdir(parents=True, exist_ok=True)
db = sqlite3.connect(dbpath)


def pk(table):
    cols = [r[1] for r in db.execute(f"pragma table_info({table})") if r[5]]
    return ", ".join(cols)


def balanced_end(s, i):
    """index after the parenthesis group opening at s[i]"""
    depth = 0
    quote = None
    while i < len(s):
        c = s[i]
        if quote:
            if c == quote:
                quote = None
        elif c in "'\"":
            quote = c
        elif c == "(":
            depth += 1
        elif c == ")":
            depth -= 1
            if depth == 0:
                return i + 1
        i += 1
    raise ValueError("unbalanced")


def operand_start(s, end):
    """start of the expression that ends at s[end] (a call or a :param)"""
    i = end
    while i > 0 and s[i - 1].isspace():
        i -= 1
    end = i
    if s[end - 1] == ")":
        depth = 0
        j = end - 1
        while j >= 0:
            if s[j] == "'":
                j = s.rfind("'", 0, j)
            elif s[j] == ")":
                depth += 1
            elif s[j] == "(":
                depth -= 1
                if depth == 0:
                    break
            j -= 1
        while j > 0 and (s[j - 1].isalnum() or s[j - 1] == "_"):
            j -= 1
        return j
    j = end
    while j > 0 and (s[j - 1].isalnum() or s[j - 1] in "_:."):
        j -= 1
    return j


def regexp(s):
    pat = re.compile(r"\s*REGEXP\s*'\^\[0-9\]\+\$'")
    while True:
        m = pat.search(s)
        if not m:
            return s
        start = operand_start(s, m.start())
        x = s[start:m.start()]
        s = s[:start] + f"({x} GLOB '[0-9]*' AND {x} NOT GLOB '*[^0-9]*')" + s[m.end():]


def json_table(s):
    while True:
        m = re.search(r"JSON_TABLE\s*\(", s)
        if not m:
            return s
        end = balanced_end(s, m.end() - 1)
        inner = s[m.end():end - 1]
        cm = re.search(r",\s*'\$\[\*\]'\s*COLUMNS\s*\((.*)\)\s*$", inner, re.S)
        source = inner[:cm.start()].strip()
        cols = []
        for col in re.split(r",\s*(?=\w+\s+\w+(?:\(\d+\))?\s+PATH)", cm.group(1).strip()):
            name, _type, path = re.match(r"(\w+)\s+(\w+(?:\(\d+\))?)\s+PATH\s+'([^']*)'", col.strip()).groups()
            cols.append(f"json_extract(value, '{path}') AS {name}")
        s = s[:m.start()] + f"(SELECT {', '.join(cols)} FROM json_each({source}))" + s[end:]


def group_concat(s):
    pos = 0
    while True:
        m = re.compile(r"GROUP_CONCAT\s*\(", re.I).search(s, pos)
        if not m:
            return s
        end = balanced_end(s, m.end() - 1)
        inner = s[m.end():end - 1]
        sep = re.search(r"\s+SEPARATOR\s+('[^']*')\s*$", inner)
        sepv = "','"
        if sep:
            sepv = sep.group(1)
            inner = inner[:sep.start()]
        om = re.search(r"\s+ORDER\s+BY\s+", inner)
        args, order = (inner[:om.start()], inner[om.start():]) if om else (inner, "")
        if sepv == "','":
            new = f"group_concat({args}{order})"
        else:
            new = f"group_concat({args}, {sepv}{order})"
        s = s[:m.start()] + new + s[end:]
        pos = m.start() + 6


def conflict_target(table, cols):
    """MySQL's ON DUPLICATE KEY fires on any unique key; SQLite's ON CONFLICT names one, so the INSERT must supply exactly one."""
    keys = [[r[1] for r in db.execute(f"pragma table_info({table})") if r[5]]]
    for idx in db.execute(f"pragma index_list({table})").fetchall():
        if idx[2]:
            keys.append([r[2] for r in db.execute(f"pragma index_info({idx[1]})")])
    supplied = []
    for key in keys:
        if key and key not in supplied and all(c in cols for c in key):
            supplied.append(key)
    if len(supplied) != 1:
        raise SystemExit(f"{table} {cols}: expected one unique key in the INSERT, found {supplied}")
    return supplied[0]


def upsert(s):
    m = re.search(r"ON DUPLICATE KEY\s+UPDATE", s)
    if not m:
        return s
    ins = re.search(r"INSERT\s+(?:OR \w+ )?INTO\s+(\w+)\s*\(([^)]*)\)", s)
    table = ins.group(1)
    cols = [c.strip() for c in ins.group(2).split(",")]
    tail = re.sub(r"VALUES\s*\(\s*(\w+)\s*\)", r"excluded.\1", s[m.end():])
    target = ", ".join(conflict_target(table, cols))
    print("upsert", table, "->", target)
    return s[:m.start()] + f"ON CONFLICT ({target}) DO UPDATE SET" + tail


def variables(s):
    """MySQL user variables kept in a temp table: SQLite has no session variables."""
    if "@" not in s:
        return s
    s = re.sub(r"\bSET\s+@(\w+)\s*=\s*(.*?);", r"INSERT OR REPLACE INTO bemart_vars VALUES ('\1', \2);", s, flags=re.S)
    s = re.sub(r"\bSELECT\s+(.*?)\s+INTO\s+@(\w+)\s+FROM", r"INSERT OR REPLACE INTO bemart_vars SELECT '\2', \1 FROM", s, flags=re.S)
    s = re.sub(r"('(?:[^']|'')*')|(?<![\w])@(\w+)", lambda m: m.group(1) or "(SELECT v FROM bemart_vars WHERE k = '%s')" % m.group(2), s)
    s = re.sub(r"(INSERT OR REPLACE INTO bemart_vars VALUES \('\w+',) \(SELECT v FROM bemart_vars WHERE k = '(\w+)'\)", r"\1 (SELECT v FROM bemart_vars WHERE k = '\2')", s)
    return "CREATE TEMP TABLE IF NOT EXISTS bemart_vars (k TEXT PRIMARY KEY, v);\n\n" + s


def interval(s):
    s = re.sub(r"DATE_SUB\(\s*datetime\('now'\),\s*INTERVAL (\d+) SECOND\s*\)", r"datetime('now', '-\1 seconds')", s)
    return re.sub(r"datetime\('now'\)\s*-\s*INTERVAL\s+(:\w+)\s+MINUTE", r"datetime('now', '-' || \1 || ' minutes')", s)


def translate(s):
    s = s.replace("18446744073709551615", "-1")  # MySQL "no limit" idiom
    s = s.replace("\\\\", "\\")  # MySQL string literals treat backslash as an escape; SQLite does not
    s = re.sub(r"SUBSTRING_INDEX\(\s*([\w.]+)\s*,\s*'_'\s*,\s*-1\s*\)", r"replace(\1, rtrim(\1, replace(\1, '_', '')), '')", s)
    s = re.sub(r"RANDOM_BYTES\(", "randomblob(", s)
    s = re.sub(r"ROW_COUNT\(\)", "changes()", s)
    s = re.sub(r"\bFORCE INDEX\s*\([^)]*\)", "", s)
    s = re.sub(r"\bINSERT IGNORE INTO", "INSERT OR IGNORE INTO", s)
    s = re.sub(r"AS\s+(UNSIGNED|SIGNED)\b", "AS INTEGER", s)
    s = re.sub(r"\bJSON_VALUE\s*\(", "json_extract(", s)
    s = re.sub(r"\bNOW\(\)", "datetime('now')", s)
    s = re.sub(r"\bLAST_INSERT_ID\(\)", "last_insert_rowid()", s)
    s = re.sub(r"\bIF\(", "iif(", s)
    s = re.sub(r"DATE_FORMAT\(\s*([^,]+?)\s*,\s*'([^']*)'\s*\)", lambda m: "strftime('%s', %s)" % (m.group(2).replace("%i", "%M").replace("%s", "%S"), m.group(1)), s)
    s = json_table(s)
    s = group_concat(s)
    s = regexp(s)
    s = upsert(s)
    s = interval(s)
    s = variables(s)
    return s


# String-typed entity parameters: SQLite returns INTEGER columns as int, which strict-typed constructors reject.
CASTS = {
    "favorite_list.sql": [("  fav.customer_id,", "  CAST(fav.customer_id AS TEXT) AS customer_id,")],
}


def post(name, text):
    for old, new in CASTS.get(name, []):
        assert old in text, (name, old)
        text = text.replace(old, new)
    # Ray.MediaQuery drops the last piece after explode(';'), so a multi-statement file must end with ';'
    if ';' in text and not text.rstrip().endswith(';'):
        text = text.rstrip() + ';\n'
    return text


for f in sorted(src.glob("*.sql")):
    override = Path(__file__).parent / "sql-overrides" / f.name
    (dst / f.name).write_text(post(f.name, override.read_text() if override.exists() else translate(f.read_text())))
