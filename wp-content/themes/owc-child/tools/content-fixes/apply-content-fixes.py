#!/usr/bin/env python3
"""
Applies a content-fixes JSON ({"pairs": [[find, replace], ...]}) to the LOCAL database:
post content/title/excerpt (not revisions) and non-serialized post meta. Prints how many
rows each pair changed. Take a backup first. For another server use wp search-replace (see
the JSON's "about").

  python3 apply-content-fixes.py FIXES.json MYSQL_BIN SOCKET [DBNAME]
"""
import json, subprocess, sys

fixes, mysql, sock = sys.argv[1:4]
db = sys.argv[4] if len(sys.argv) > 4 else 'local'
pairs = json.load(open(fixes))['pairs']

def run(sql):
    r = subprocess.run([mysql, '-uroot', '-proot', '-S', sock, db, '-N', '-B', '-e', sql], capture_output=True, text=True)
    return r.stdout.strip()

def esc(s):
    return s.replace('\\', '\\\\').replace("'", "''")

for find, repl in pairs:
    f, r = esc(find), esc(repl)
    before = 0
    for tbl, col, where in (('wp_posts', 'post_content', "post_type<>'revision'"), ('wp_posts', 'post_title', "post_type<>'revision'"),
                            ('wp_posts', 'post_excerpt', "post_type<>'revision'"),
                            ('wp_postmeta', 'meta_value', "meta_value NOT REGEXP '^[aOs]:[0-9]+'")):
        n = int(run(f"SELECT COUNT(*) FROM {tbl} WHERE BINARY {col} LIKE '%{f}%' AND {where}") or 0)
        if n:
            run(f"UPDATE {tbl} SET {col}=REPLACE({col}, '{f}', '{r}') WHERE BINARY {col} LIKE '%{f}%' AND {where}")
        before += n
    print(f"{before:3d} rows  {find!r} -> {repl!r}")
