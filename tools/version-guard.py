#!/usr/bin/env python3
"""Peetri Pizza — version guard (19.54).

Fails when code in app/peetripizza changed but <meta name="peetri-release"> did not go up,
or when the version went down. Catches two real problems from December 2026:
  * two PRs carrying the same version (19.32.0 and 19.36.0 shipped twice, #204/#205 both said 19.48.0);
  * files pushed to main without a version bump (19.46 patch shipped only dashboard.php, the server stopped at 19.47).

Usage: python3 tools/version-guard.py <base-commit> <head-commit>
  pull_request: base = HEAD^1 of the merge ref (main at merge time), head = HEAD
  push to main: base = github.event.before, head = HEAD
Changes that never reach the server do not need a bump: *.md, tools/release-manifest.php, private_data/.
Read only: runs git show / git diff, changes nothing.
"""
import re
import subprocess
import sys

APP = "app/peetripizza/"
DASH = APP + "dashboard.php"


def git(*args):
    return subprocess.run(["git", *args], check=True, capture_output=True, text=True).stdout


def version(ref):
    try:
        text = git("show", f"{ref}:{DASH}")
    except subprocess.CalledProcessError:
        return None
    m = re.search(r'name="peetri-release"\s+content="([0-9.]+)"', text)
    return m.group(1) if m else None


def key(v):
    return tuple(int(x) for x in v.split("."))


def shipped(path):
    if not path.startswith(APP):
        return False
    rel = path[len(APP):]
    return not (rel.endswith(".md") or rel == "tools/release-manifest.php" or rel.startswith("private_data/"))


def main():
    if len(sys.argv) != 3:
        print(__doc__)
        return 2
    base, head = sys.argv[1], sys.argv[2]
    old, new = version(base), version(head)
    changed = [p for p in git("diff", "--name-only", base, head).splitlines() if shipped(p)]
    print(f"main version: {old} | this version: {new} | app files that reach the server: {len(changed)}")
    for p in changed[:20]:
        print("  " + p)
    if not new:
        print("FAIL: <meta name=\"peetri-release\"> missing in dashboard.php")
        return 1
    if old and key(new) < key(old):
        print(f"FAIL: version went down ({old} -> {new}). Take main and raise the version above {old}.")
        return 1
    if changed and old and key(new) == key(old):
        print(f"FAIL: app code changed but the version is still {old}. Raise <meta name=\"peetri-release\"> above {old}"
              " (otherwise no SSH patch is built, or two releases get the same number).")
        return 1
    print("PASS")
    return 0


if __name__ == "__main__":
    sys.exit(main())
