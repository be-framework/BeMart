#!/usr/bin/env python3
"""Build var/db/wasm.sqlite3 from the MySQL schema and seeds (verification tooling)."""
import re, sqlite3, subprocess, sys
from pathlib import Path

root = Path(__file__).resolve().parents[2]
out = root / "var/db/wasm.sqlite3"
out.parent.mkdir(parents=True, exist_ok=True)
out.unlink(missing_ok=True)


def schema(sql: str) -> str:
    sql = re.sub(r"^--.*$", "", sql, flags=re.M)
    sql = sql.replace(" unsigned", "")
    sql = re.sub(r"\) ENGINE=[^;]*;", ");", sql)
    tables = re.split(r"(?=CREATE TABLE )", sql)
    result = []
    for chunk in tables:
        m = re.match(r"CREATE TABLE `(\w+)`\s*\(", chunk)
        if not m:
            result.append(chunk)
            continue
        name = m.group(1)
        lines = chunk.split("\n")
        body, indexes, auto = [], [], None
        for line in lines:
            s = line.strip()
            km = re.match(r"(UNIQUE )?KEY `(\w+)`\s*\(([^)]*)\),?$", s)
            if km:
                indexes.append(f"CREATE {'UNIQUE ' if km.group(1) else ''}INDEX `{km.group(2)}` ON `{name}` ({km.group(3)});")
                continue
            if "AUTO_INCREMENT" in s:
                auto = re.match(r"`(\w+)`", s).group(1)
                line = re.sub(r"`(\w+)`\s+\w+(\(\d+\))?( unsigned)? NOT NULL AUTO_INCREMENT", r"`\1` INTEGER PRIMARY KEY AUTOINCREMENT", line)
            body.append(line)
        text = "\n".join(body)
        if auto:
            text = re.sub(r"\n\s*PRIMARY KEY \(`%s`\),?" % auto, "", text)
        # a trailing comma before ')' left by removed lines
        text = re.sub(r",(\s*\n\s*\);)", r"\1", text)
        text = re.sub(r",(\s*\n\))", r"\1", text)
        result.append(text + "\n" + "\n".join(indexes) + "\n")
    return "\n".join(result)


def dml(sql: str) -> str:
    sql = re.sub(r"^SET [^;]*;", "", sql, flags=re.M)
    sql = sql.replace("NOW()", "datetime('now')")
    sql = re.sub(r"^TRUNCATE TABLE (`\w+`);", r"DELETE FROM \1;", sql, flags=re.M)
    if "ON DUPLICATE KEY UPDATE" in sql:
        sql = re.sub(r"ON DUPLICATE KEY UPDATE.*?;", ";", sql, flags=re.S)
        sql = sql.replace("INSERT INTO", "INSERT OR REPLACE INTO")
    return sql


db = sqlite3.connect(out)
db.executescript(schema((root / "sql/schema/bemart-schema.sql").read_text()))
for f in ["sql/seed/mtb-master.sql", "sql/seed/dtb-system-master.sql"]:
    db.executescript(dml((root / f).read_text()))
db.commit()
db.close()
subprocess.run([sys.executable, str(root / "sql/seed/build-dev-fixture.py")], check=True)
db = sqlite3.connect(out)
db.executescript(dml((root / "sql/seed/dev-fixture.sql").read_text()))
db.commit()
print("tables:", db.execute("select count(*) from sqlite_master where type='table'").fetchone()[0])

db.close()
# the IdeaStore catalog: the same loader reset-dev.sh runs, pointed at SQLite
loader = (root / "sql/seed/load-idea-catalog.php").read_text()
loader = re.sub(r"\$dsn = sprintf\(.*?\);\n\$pdo = new PDO\(.*?\]\);", "$pdo = new PDO('sqlite:%s', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);" % out, loader, flags=re.S)
loader = loader.replace("$pdo->exec('SET FOREIGN_KEY_CHECKS=0');", "").replace("$pdo->exec('SET FOREIGN_KEY_CHECKS=1');", "")
loader = loader.replace('TRUNCATE TABLE {$t}', 'DELETE FROM {$t}')
tmp = root / "var/db/load-catalog.php"
tmp.write_text(loader.replace("__DIR__", repr(str(root / "sql/seed"))))
limit = sys.argv[1] if len(sys.argv) > 1 else "0"
subprocess.run(["php", str(tmp), limit], check=True)
tmp.unlink()

# demo credentials (same defaults as sql/reset-dev.sh; admin has no default there, so a fixed demo value is used)
member_pw = "local-dev-member-password"
admin_pw = "wasm-demo-admin-password"
hash_php = "echo password_hash(getenv('P'), PASSWORD_BCRYPT, ['cost' => 10]);"
def bcrypt(p):
    import os
    return subprocess.run(["php", "-r", hash_php], env={**os.environ, "P": p}, capture_output=True, text=True, check=True).stdout
db = sqlite3.connect(out)
db.execute("UPDATE dtb_customer SET password=? WHERE email='login-test@example.com'", (bcrypt(member_pw),))
db.execute("UPDATE dtb_member SET password=? WHERE login_id='test-admin'", (bcrypt(admin_pw),))
db.commit()
db.close()
