#!/usr/bin/env bash
# 19.93: may the automatic deploy install what is on main? Only after the release check (all API suites) passed for it.
# «SSH patch» (~1 min) and «Peetri Pizza — release check» (~6 min) run at the same time after a merge, and the deploy
# starts when EITHER of them ends. This script answers for the checked-out commit:
#   prints go=1  -> tests passed, install
#   prints go=0  -> tests still running (or not started): the end of the release check starts the deploy again
#   exit 1       -> tests failed: nothing is installed
# usage: peetri-deploy-gate.sh <owner/repo> <commit>     needs GH_TOKEN (actions: read, contents: read)
set -euo pipefail
repo="$1"; head="$2"
# newest commit with app code; the bot's patch commits change only patches/ and get no release check
code=$(gh api "repos/$repo/commits?sha=$head&path=app/peetripizza&per_page=1" --jq '.[0].sha // ""')
[[ "$code" =~ ^[0-9a-f]{40}$ ]] || { echo '::error::Cannot find the last app commit' >&2; exit 1; }
run=$(gh api "repos/$repo/actions/workflows/peetri-release-check.yml/runs?branch=main&event=push&per_page=1" \
  --jq '.workflow_runs[0] // empty | [.head_sha, .status, (.conclusion // "none")] | join(" ")')
read -r sha status conclusion <<< "${run:-none none none}"
wait_() { echo "::notice::$1 The deploy starts by itself when the release check ends." >&2; echo 'go=0'; exit 0; }
[[ "$sha" =~ ^[0-9a-f]{40}$ ]] || wait_ 'No release check on main yet.'
if [[ "$sha" != "$code" ]]; then
  # the newest check must contain this app code, else it tested an older version
  rel=$(gh api "repos/$repo/compare/$code...$sha" --jq .status)
  [[ "$rel" == ahead ]] || wait_ "The release check for ${code:0:7} has not started."
fi
[[ "$status" == completed ]] || wait_ "The release check for ${sha:0:7} is still running."
[[ "$conclusion" == success ]] || { echo "::error::Release check for ${sha:0:7}: $conclusion. Nothing was installed. After a fix (or a green re-run) the deploy starts by itself." >&2; exit 1; }
echo 'go=1'
