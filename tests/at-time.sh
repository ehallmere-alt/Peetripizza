#!/usr/bin/env bash
# Peetri Pizza — run API suites on another day and hour, so a test that fails only in the evening, after midnight or
# around a holiday is found here and not by a red mail from GitHub. Development only.
#   tests/at-time.sh "2027-01-08 23:40:00"                    # all API suites
#   tests/at-time.sh "2027-01-08 23:40:00" v19800 v209500     # only these
# Works on its own copy, in its own network, so several can run side by side. Needs Linux and the «faketime» package.
set -euo pipefail
WHEN="$1"; shift; export TZ=Europe/Tallinn SUITES="$*"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; export COPY="$(mktemp -d)"; trap 'rm -rf "$COPY"' EXIT
mkdir "$COPY/tmp"; (cd "$ROOT" && tar c --exclude=tests/api/web --exclude=__pycache__ tests tools app .github docs ./*.md) | tar x -C "$COPY"
export TMPDIR="$COPY/tmp" FAKE_UTIME=1 # file times follow the moved clock too
unshare -rnpmf --mount-proc bash -c '
  mount -t tmpfs tmpfs /dev/shm; cd "$COPY"
  python3 -c "import fcntl,socket,struct; fcntl.ioctl(socket.socket(),0x8914,struct.pack(\"16sh14x\",b\"lo\",73))" # loopback up
  exec faketime "$1" bash -c "
    [[ -z \$SUITES ]] && exec bash tests/run-all.sh api
    bad=0; for s in \$SUITES; do echo \"=== api/\$s.py\"; bash tests/api/setup.sh app/peetripizza >/dev/null; python3 tests/api/\$s.py || { bad=1; echo \"FAILED: api/\$s.py\"; }; done; pkill -f \"^php -S 127\" || true; exit \$bad"' _ "$WHEN"
