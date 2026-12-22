#!/usr/bin/env bash
# push the current service code (start.sh + the shop) into the already-running
# team boxes and restart each service, WITHOUT wiping the game or volumes.
# run from the repo root in WSL after `git pull`:   bash scripts/apply-box-update.sh
set -e
cd "$(dirname "$0")/.."
for t in team1 team2 team3 team4 team5 house; do
  c="adlab-${t}-1"
  echo "== $c"
  docker cp box/services/. "$c:/opt/services/"
  docker exec "$c" sh -c 'chown -R abc:abc /opt/services && chmod +x /opt/services/start.sh /opt/services/shop/start.sh 2>/dev/null; true'
  docker exec "$c" restart-service
done
echo
echo "php -S processes on house (want > 1 for workers):"
docker exec adlab-house-1 sh -c 'pgrep -f "php -S" | wc -l'
