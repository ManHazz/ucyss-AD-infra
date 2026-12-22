#!/usr/bin/env bash
# attaches ForcAD's containers to the adlab networks. run after every
#   control.py start   (and after any forcad restart).
#
#   celery workers  -> game     run the checkers against 10.60.N.2
#   http-receiver   -> game     10.60.0.10:5000, teams submit flags here
#   nginx           -> ingress  10.70.0.3, caddy serves the scoreboard from it
#
# names come from forcad's compose project (folder name "ForcAD" -> "forcad-...").
# override with PROJECT=xyz if you cloned it somewhere else.
set -euo pipefail

PROJECT="${PROJECT:-forcad}"
GAME="${GAME_NET:-adlab_game}"
INGRESS="${INGRESS_NET:-adlab_ingress}"

attach() {  # container network [ip]
  local c=$1 net=$2 ip=${3:-}
  if ! docker inspect "$c" >/dev/null 2>&1; then
    echo "  !! $c not found (is forcad running? docker ps)"; return 1
  fi
  if docker inspect -f '{{range $k,$v := .NetworkSettings.Networks}}{{$k}} {{end}}' "$c" | grep -qw "$net"; then
    echo "  $c already on $net"; return 0
  fi
  if [ -n "$ip" ]; then
    docker network connect --ip "$ip" "$net" "$c"
  else
    docker network connect "$net" "$c"
  fi
  echo "  $c -> $net ${ip}"
}

echo "checker workers:"
workers=$(docker ps --format '{{.Names}}' | grep -E "^${PROJECT}-celery-[0-9]+$" || true)
[ -n "$workers" ] || echo "  !! no ${PROJECT}-celery-N containers running"
for w in $workers; do attach "$w" "$GAME"; done

echo "flag receiver:"
attach "${PROJECT}-http-receiver-1" "$GAME" 10.60.0.10

echo "scoreboard:"
attach "${PROJECT}-nginx-1" "$INGRESS" 10.70.0.3

echo
echo "teams submit with:  submit-flag <FLAG> [FLAG...]   (token in ~/team-token inside their box)"
