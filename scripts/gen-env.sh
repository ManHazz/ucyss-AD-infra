#!/usr/bin/env bash
# creates .env with random desktop passwords. wont overwrite an existing one.
set -euo pipefail
cd "$(dirname "$0")/.."

if [ -e .env ]; then
  echo ".env already exists, not touching it"
  exit 1
fi

rand() { openssl rand -base64 24 | tr -d '/+=' | cut -c1-20; }

{
  echo "# public domain for caddy, e.g. aimanctf.duckdns.org (use localhost for local tests)"
  echo "DOMAIN=localhost"
  echo "# your own public ip, only it can open /admin"
  echo "ADMIN_IP=127.0.0.1"
  echo "# duckdns token, only used by scripts/duckdns.sh"
  echo "DUCKDNS_TOKEN="
  for i in 1 2 3 4 5; do echo "TEAM${i}_PASS=$(rand)"; done
  echo "HOUSE_PASS=$(rand)"
} > .env

chmod 600 .env
echo "wrote .env, edit DOMAIN and ADMIN_IP before the event"
