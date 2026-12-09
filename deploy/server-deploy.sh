#!/bin/sh
# Deploys one commit of main on the server. Installed as /opt/miranda/deploy.sh and run in two ways:
#
#   - by GitHub Actions, as the forced command of its deploy key in ~deploy/.ssh/authorized_keys: whatever the
#     workflow sends is only read as the commit id to deploy (SSH_ORIGINAL_COMMAND), never run;
#   - by hand: /opt/miranda/deploy.sh [commit]   (no commit: the newest on main)
#
# The containers' definition is /opt/miranda/compose.yaml, the server's own copy: a commit can change the app, not how
# it runs on this machine. Copy deploy/compose.yaml over it by hand when that should change (deploy/README.md).
set -eu

ROOT=/opt/miranda
SOURCE="$ROOT/source"
KEEP_IMAGES=3

exec 9> "$ROOT/.deploy.lock"
flock -n 9 || { echo "Another deploy is running."; exit 1; }

cd "$SOURCE"
git fetch --quiet origin main
target="${1:-${SSH_ORIGINAL_COMMAND:-}}"
[ -n "$target" ] || target=$(git rev-parse origin/main)
case "$target" in
  *[!0-9a-f]*) echo "Not a commit id."; exit 2 ;;
esac
[ "${#target}" -eq 40 ] || { echo "Not a full commit id."; exit 2; }
git merge-base --is-ancestor "$target" origin/main || { echo "$target is not on main."; exit 3; }

git checkout --quiet --force --detach "$target"
echo "Building $(git log -1 --format='%h %s')"
docker build --quiet -t "miranda-app:$target" -t miranda-app:latest . > /dev/null

if ! cmp -s deploy/compose.yaml "$ROOT/compose.yaml"; then
  echo "Note: deploy/compose.yaml differs from $ROOT/compose.yaml, which stays in use until it's copied by hand."
fi
docker compose --env-file "$ROOT/.env" -f "$ROOT/compose.yaml" up -d --wait
echo "Deployed $target"

# The newest few builds stay, for a rollback (deploy/README.md)
docker image ls miranda-app --format '{{.Tag}}' | grep -E '^[0-9a-f]{40}$' | tail -n +$((KEEP_IMAGES + 1)) \
  | xargs -r -I{} docker image rm "miranda-app:{}" > /dev/null
docker image prune -f > /dev/null
