#!/usr/bin/env python3
"""Prepare every translated query against the SQLite database. Usage: check-sql.py <dir> <db>"""
import re, sqlite3, sys
from pathlib import Path
db = sqlite3.connect(sys.argv[2])
bad = 0
for f in sorted(Path(sys.argv[1]).glob("*.sql")):
    sql = f.read_text()
    params = {p: 1 for p in re.findall(r":(\w+)", re.sub(r"'[^']*'", "", sql))}
    try:
        for stmt in [x for x in re.split(r";\s*\n", sql) if x.strip()]:
            if stmt.lstrip().startswith("CREATE TEMP"):
                db.execute(stmt); continue
            db.execute("EXPLAIN " + stmt, {k: v for k, v in params.items() if re.search(r":%s\b" % k, stmt)})
    except Exception as e:
        bad += 1
        print(f.name, "->", e)
print("failed:", bad)
sys.exit(1 if bad else 0)
