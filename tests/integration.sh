#!/usr/bin/env bash
set -euo pipefail
binary="$(realpath "${1:?Supply path to compiled build service}")"
tmp="$(mktemp -d)"
pid=""
cleanup() {
    if [[ -n "$pid" ]]; then kill "$pid" 2>/dev/null || true; wait "$pid" 2>/dev/null || true; fi
    rm -rf "$tmp"
}
trap cleanup EXIT
export BBP_BUILD_API_TOKEN="$(php -r 'echo bin2hex(random_bytes(32));')"
export BBP_BUILD_API_TIMEOUT=2
export STATIC_BUILD_CONFIG="$tmp/config.json"
export TEST_ROOT="$tmp"
export TEST_PORT="$(python3 -c 'import socket; s=socket.socket(); s.bind(("127.0.0.1",0)); print(s.getsockname()[1])')"
export BBP_BUILD_API_URL="http://127.0.0.1:$TEST_PORT"
python3 - <<'PY'
import json, os
root = os.environ["TEST_ROOT"]
targets = {}
for name in ("success", "failure"):
    directory = os.path.join(root, name)
    os.mkdir(directory)
    targets[name] = dict(TokenEnv="BBP_BUILD_API_TOKEN", Directory=directory,
        Build=["/bin/sh", "-c", "touch built" if name == "success" else "exit 1"],
        Publish=["/bin/sh", "-c", "test -f built && touch published"],
        TimeoutSeconds=10)
with open(os.environ["STATIC_BUILD_CONFIG"], "w") as f:
    json.dump(dict(Listen="127.0.0.1:"+os.environ["TEST_PORT"], StateDirectory=root+"/state", Targets=targets), f)
PY
"$binary" >"$tmp/service.log" 2>&1 &
pid=$!
for i in {1..50}; do
    if curl -s -o /dev/null "$BBP_BUILD_API_URL/builds/probe"; then break; fi
    kill -0 "$pid" || { cat "$tmp/service.log"; exit 1; }
    sleep 0.1
done
php tests/integration.php || { cat "$tmp/service.log"; exit 1; }
test -f "$tmp/success/published"
test ! -e "$tmp/failure/published"
python3 - <<'PY'
import json, os
with open(os.environ["TEST_ROOT"]+"/state/jobs.json") as f:
    assert len(json.load(f)) == 2
PY
