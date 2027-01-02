#!/usr/bin/env bash
# Peetri Pizza — run every test suite, each on its own clean copy of the app (18.65, owner 08.12:
# «сделаем тесты, чтобы все работало и не мешало друг другу»). Development only, never on the server.
#   tests/run-all.sh                  # all suites
#   tests/run-all.sh api              # only the API suites
#   tests/run-all.sh browser          # only the browser suite
# Needs PHP 8.1+ (with gd), Python 3, Node 18+ with playwright. QR decode check also wants: pip install zxing-cpp pillow
set -uo pipefail
export TZ=Europe/Tallinn # 21.0.88: the kitchens live by Tallinn time; in UTC «tomorrow» of a test was already today between 00:00 and 02:00 (v215200, v215300)
HERE="$(cd "$(dirname "$0")" && pwd)"; APP="$HERE/../app/peetripizza"; WHAT="${1:-all}"
FAILED=(); PASSED=()
run(){ local name="$1"; shift; echo; echo "=== $name"; if "$@"; then PASSED+=("$name"); else FAILED+=("$name"); fi; }
fresh_api(){ bash "$HERE/api/setup.sh" "$APP" >/dev/null; }
stop_servers(){ pkill -f "php -S 127.0.0.1:809[6789]" 2>/dev/null || true; sleep 0.5; }

if [[ "$WHAT" == all || "$WHAT" == api ]]; then
  # source contracts (no server)
  for t in "$APP"/tools/test-*.py; do run "tools/$(basename "$t")" python3 "$t"; done
  run "api/v18461.py" python3 "$HERE/api/v18461.py"
  # each server suite gets a clean copy; v1845 builds on v1844's leftovers on purpose, so they share one copy
  fresh_api; run "api/battery.py" python3 "$HERE/api/battery.py"
  fresh_api; run "api/v1844.py" python3 "$HERE/api/v1844.py"; run "api/v1845.py" python3 "$HERE/api/v1845.py"
  for t in v1846 v1847 v1865 v1901 v1970 v1990 v19100 v19120 v19130 v19180 v19210 v19240 v19250 v19280 v19290 v19320 v19340 v19350 v19360 v19370 v19390 v19410 v19420 v19430 v19440 v19450 v19470 v19480 v19490 v19500 v19510 v19530 v19570 v19580 v19590 v19710 v19720 v19730 v19740 v19750 v19760 v19790 v19800 v19830 v19840 v19850 v19860 v19870 v19880 v19890 v19930 v19950 v19960 v19980 v20000 v20100 v20200 v20300 v20400 v20600 v20700 v20500 v20800 v201000 v201100 v201300 v201200 v201600 v201500 v201800 v202100 v202500 v202600 v202700 v202800 v202900 v203000 v203100 v203200 v203400 v203500 v203800 v203700 v203900 v204100 v204110 v204200 v204500 v204300 v204400 v204800 v204900 v205000 v205200 v205300 v205400 v205500 v205700 v205800 v205900 v206000 v204000 v206100 v207000 v206200 v207600 v207800 v208000 v208700 v208900 v209100 v209400 v209500 v209900 v206500 v206900 v207400 v206400 v206800 v208800 v209800 v209600 v209950 v209990 v211700 v211900 v212000 v212100 v212400 v212500 v212600 v212700 v212800 v212900 v213000 v213100 v213200 v213300 v213400 v213500 v213600 v213700 v213900 v214000 v214100 v214200 v214500 v214700 v215000 v215100 v215200 v215300 v215400 v215500 v215600 v215700 v215800 v215900 v216000 v216100 v216200 v217200 v217400 v217500 v217600 v217700 v217900 v218800 v219100 v219300 v219400 v219600 v219700 v219900 v221000 v221200 v221400 v2211000 v218600; do fresh_api; run "api/$t.py" python3 "$HERE/api/$t.py"; done
  stop_servers
fi
if [[ "$WHAT" == all || "$WHAT" == browser ]]; then
  stop_servers
  VER=$(grep -o 'name="peetri-release" content="[0-9.]*"' "$APP/dashboard.php" | grep -o '[0-9][0-9.]*')
  (bash "$HERE/browser/serve.sh" "$APP" >/tmp/pp-browser-serve.log 2>&1 &); sleep 2
  run "browser/run-tests.js" env NODE_PATH="$(npm root -g 2>/dev/null)" node "$HERE/browser/run-tests.js" http://127.0.0.1:8099/peetripizza/ "$VER"
  stop_servers
fi
echo; echo "=== Summary: ${#PASSED[@]} suites passed, ${#FAILED[@]} failed"
for f in "${FAILED[@]}"; do echo "FAILED: $f"; done
[[ ${#FAILED[@]} -eq 0 ]]
