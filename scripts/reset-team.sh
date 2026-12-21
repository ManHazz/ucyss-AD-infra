#!/usr/bin/env bash
# wipe a team box back to the original image (code + desktop).
# usage: ./scripts/reset-team.sh team3
set -euo pipefail
cd "$(dirname "$0")/.."

t="${1:?usage: reset-team.sh team1..team5|house}"
read -r -p "reset $t? this deletes their patches. [y/N] " ok
[ "$ok" = "y" ] || exit 1

docker compose rm -sf "$t"
docker volume rm "adlab_${t}-services" "adlab_${t}-config"
docker compose up -d "$t"
echo "$t reset"
