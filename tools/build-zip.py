#!/usr/bin/env python3
"""Build the installable plugin ZIP in dist/ from the mahalogin/ folder.

The archive always has the top-level folder `mahalogin/` so it can be
installed directly from WordPress admin (Plugins -> Add New -> Upload Plugin).
"""
import os
import sys
import zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SRC = os.path.join(ROOT, "mahalogin")
DIST = os.path.join(ROOT, "dist")
VERSION = "1.4.1"

EXCLUDE_NAMES = {".DS_Store", "Thumbs.db", ".git", ".gitignore", ".idea", ".vscode", "node_modules"}
EXCLUDE_EXT = {".map", ".log", ".tmp", ".bak", ".orig", ".zip", ".env"}


def main() -> int:
    if not os.path.isfile(os.path.join(SRC, "mahalogin.php")):
        print("Source folder not found: " + SRC)
        return 1
    os.makedirs(DIST, exist_ok=True)
    out = os.path.join(DIST, "MahaLogin-%s.zip" % VERSION)
    if os.path.exists(out):
        os.remove(out)
    count = 0
    with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as zf:
        for base, dirs, files in os.walk(SRC):
            dirs[:] = sorted(d for d in dirs if d not in EXCLUDE_NAMES and not d.startswith("."))
            for name in sorted(files):
                if name in EXCLUDE_NAMES or name.startswith("."):
                    continue
                if os.path.splitext(name)[1].lower() in EXCLUDE_EXT:
                    continue
                # Never ship licensed font binaries.
                if os.path.splitext(name)[1].lower() in {".woff", ".woff2", ".ttf", ".otf", ".eot"}:
                    print("Refusing to package a font file: " + name)
                    return 1
                full = os.path.join(base, name)
                rel = os.path.relpath(full, SRC).replace(os.sep, "/")
                zf.write(full, "mahalogin/" + rel)
                count += 1
    size = os.path.getsize(out)
    print("Built %s (%d files, %d bytes)" % (os.path.relpath(out, ROOT), count, size))
    return 0


if __name__ == "__main__":
    sys.exit(main())
