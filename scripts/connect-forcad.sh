#!/usr/bin/env bash
# ForcAD runs its own compose project. this attaches its containers to our
# game network so:
#   - checkers (celery workers) can reach 10.60.x.2:8000 to plant/check flags
#   - teams can submit flags to 10.60.0.10 (tcp receiver)
# run it after ForcAD is started, and again if you restart ForcAD.
#
# container names depend on ForcAD's version, check with:
#   docker ps --format '{{.Names}}'
# and override the patterns below if needed.
set -euo pipefail

NET="${NET:-adlab_game}"
WORKER_PATTERN="${WORKER_PATTERN:-celery}"
TCP_PATTERN="${TCP_PATTERN:-tcp_receiver}"
HTTP_PATTERN="${HTTP_PATTERN:-http_receiver}"

connect() {  # name [ip]
  if docker inspect -f '{{json .NetworkSettings.Networks}}' "$1" | grep -q "\"$NET\""; then
    echo "  $1 already on $NET"
  elif [ -n "${2:-}" ]; then
    docker network connect --ip "$2" "$NET" "$1" && echo "  $1 -> $2"
  else
    docker network connect "$NET" "$1" && echo "  $1 -> $NET"
  fi
}

names=$(docker ps --format '{{.Names}}')

echo "workers:"
for c in $(echo "$names" | grep -i "$WORKER_PATTERN" || true); do connect "$c"; done

tcp=$(echo "$names" | grep -i "$TCP_PATTERN" | head -n1 || true)
http=$(echo "$names" | grep -i "$HTTP_PATTERN" | head -n1 || true)

echo "flag receivers:"
[ -n "$tcp" ]  && connect "$tcp" 10.60.0.10  || echo "  no tcp receiver found (pattern: $TCP_PATTERN)"
[ -n "$http" ] && connect "$http" 10.60.0.11 || echo "  no http receiver found (pattern: $HTTP_PATTERN)"
