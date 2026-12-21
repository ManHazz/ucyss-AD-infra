#!/usr/bin/env bash
# points your duckdns name at this VM's public ip. run once after the VM
# starts (azure can give a new ip after a deallocate), or put it in cron:
#   */5 * * * * /path/to/adlab/scripts/duckdns.sh >/dev/null 2>&1
set -euo pipefail
cd "$(dirname "$0")/.."
set -a; . ./.env; set +a

: "${DUCKDNS_TOKEN:?set DUCKDNS_TOKEN in .env}"
SUB="${DOMAIN%.duckdns.org}"

curl -fsS "https://www.duckdns.org/update?domains=${SUB}&token=${DUCKDNS_TOKEN}&ip="
echo
