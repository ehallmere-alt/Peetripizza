#!/usr/bin/env bash
# Usage: ./serve.sh /path/to/unpacked/release   (folder that contains dashboard.php)
# Serves a COPY of the release at http://127.0.0.1:8099/peetripizza/ with a fake session.
set -euo pipefail
SRC="$(cd "$1" && pwd)"; HERE="$(cd "$(dirname "$0")" && pwd)"
WEB="$(mktemp -d)"; mkdir -p "$WEB/peetripizza"; cp -r "$SRC/." "$WEB/peetripizza/"; mkdir -p "$WEB/peetripizza/private_data"
# 20.40: the copy never talks to the real sites: nothing listens on :8098 here, so every such request ends at once.
grep -rlE "https://(peetripizza|pappapizza)\.ee" "$WEB/peetripizza/api" "$WEB/peetripizza/auth" | xargs -r sed -i -E 's#https://(peetripizza|pappapizza)\.ee#http://127.0.0.1:8098#g'
echo "Serving copy in $WEB on http://127.0.0.1:8099/peetripizza/dashboard.php"
PP_DOUGH_ANYDAY=1 PP19100_WAIT_S=3 exec php -d auto_prepend_file="$HERE/fake-session.php" -S 127.0.0.1:8099 -t "$WEB"
