#!/usr/bin/env bash
# usage: setup.sh <release dir> -> isolated app :8097, mock router :8098, legacy mock :8099, Google/Claude mock :8096
set -euo pipefail
A="$(cd "$(dirname "$0")" && pwd)"
SRC="$1"
pkill -f "^php -S 127[.]0[.]0[.]1:809[6789]" || true
# 19.65: pkill does not wait. In the full run the old server (4 workers) could still hold :8097 when the new one
# started, so the new one failed to bind and the suite talked to the old, deleted copy (random fails of v19250/v19280).
for _ in $(seq 1 50); do pgrep -f "^php -S 127[.]0[.]0[.]1:809[6789]" >/dev/null || break; sleep 0.1; done
pkill -9 -f "^php -S 127[.]0[.]0[.]1:809[6789]" 2>/dev/null || true
W="$A/web/d1/d2"
rm -rf "$A/web"
rm -f "$A/internal-orders.json" "$A/bonus-ops.json" "$A"/mock-kb-*.json
mkdir -p "$W"
# 18.65: the login limit lives in the system temp folder (pp-login-*.json), outside this copy. Clear it, so the
# logins of one suite never make the next one get 429.
rm -f "$(php -r 'echo sys_get_temp_dir();')"/pp-login-*.json
cp -r "$SRC" "$W/peetripizza"
mkdir -p "$W/peetripizza/private_data"
# 20.5: the website pizzas are added on the first visit; the older suites count their own recipes, so they start with that done
echo '{"v":"20.5.0","seen":[]}' > "$W/peetripizza/private_data/recipes-site-v20500.json"
# Replace the entire upstream origin inside the copied app. No production host is contacted.
grep -rl "https://peetripizza.ee" "$W/peetripizza/api" "$W/peetripizza/auth" | xargs -r sed -i 's#https://peetripizza.ee#http://127.0.0.1:8098#g'
# 19.88: the second public site (Pappa menu and prices)
grep -rl "https://pappapizza.ee" "$W/peetripizza/api" "$W/peetripizza/auth" | xargs -r sed -i 's#https://pappapizza.ee#http://127.0.0.1:8098/pappa#g'
echo ok > "$A/mode.txt"
(cd "$A" && nohup php -S 127.0.0.1:8099 upstream.php >"$A/legacy-up.log" 2>&1 &)
(cd "$A" && nohup php -S 127.0.0.1:8098 upstream-v1844.php >"$A/up.log" 2>&1 &)
# 19.53: Google (OAuth, Gmail) and Claude API mock for Kaebused; the app uses it only with PP1843_TEST_MODE=1
(cd "$A" && nohup php -S 127.0.0.1:8096 kaebused-mock-v19530.php >"$A/kb-mock.log" 2>&1 &)
(PHP_CLI_SERVER_WORKERS=4 PP_OS_CSS_ONE=0 PP1843_TEST_MODE=1 PP19530_MOCK=http://127.0.0.1:8096 PP_DOUGH_ANYDAY=1 nohup php -S 127.0.0.1:8097 -t "$W" >"$A/web.log" 2>&1 &)
# 19.65: wait until all four servers answer (was a blind «sleep 1»)
for port in 8096 8097 8098 8099; do for _ in $(seq 1 50); do (exec 3<>/dev/tcp/127.0.0.1/$port) 2>/dev/null && break; sleep 0.1; done; done
sleep 0.2
echo "web=$W"
