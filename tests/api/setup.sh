#!/usr/bin/env bash
# usage: setup.sh <release dir> -> isolated app :8097, mock router :8098, legacy mock :8099, Google/Claude mock :8096
set -euo pipefail
A="$(cd "$(dirname "$0")" && pwd)"
SRC="$1"
pkill -f "^php -S 127[.]0[.]0[.]1:809[6789]" || true
W="$A/web/d1/d2"
rm -rf "$A/web"
rm -f "$A/internal-orders.json" "$A/bonus-ops.json" "$A"/mock-kb-*.json
mkdir -p "$W"
# 18.65: the login limit lives in the system temp folder (pp-login-*.json), outside this copy. Clear it, so the
# logins of one suite never make the next one get 429.
rm -f "$(php -r 'echo sys_get_temp_dir();')"/pp-login-*.json
cp -r "$SRC" "$W/peetripizza"
mkdir -p "$W/peetripizza/private_data"
# Replace the entire upstream origin inside the copied app. No production host is contacted.
grep -rl "https://peetripizza.ee" "$W/peetripizza/api" "$W/peetripizza/auth" | xargs -r sed -i 's#https://peetripizza.ee#http://127.0.0.1:8098#g'
echo ok > "$A/mode.txt"
(cd "$A" && nohup php -S 127.0.0.1:8099 upstream.php >"$A/legacy-up.log" 2>&1 &)
(cd "$A" && nohup php -S 127.0.0.1:8098 upstream-v1844.php >"$A/up.log" 2>&1 &)
# 19.53: Google (OAuth, Gmail) and Claude API mock for Kaebused; the app uses it only with PP1843_TEST_MODE=1
(cd "$A" && nohup php -S 127.0.0.1:8096 kaebused-mock-v19530.php >"$A/kb-mock.log" 2>&1 &)
(PHP_CLI_SERVER_WORKERS=4 PP1843_TEST_MODE=1 PP19530_MOCK=http://127.0.0.1:8096 PP_DOUGH_ANYDAY=1 nohup php -S 127.0.0.1:8097 -t "$W" >"$A/web.log" 2>&1 &)
sleep 1
echo "web=$W"
