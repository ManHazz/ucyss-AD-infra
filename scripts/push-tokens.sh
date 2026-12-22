#!/usr/bin/env bash
# copies each team's ForcAD token into its box as ~/team-token, so
# `submit-flag` works with no setup. run after forcad has started
# (and again after control.py reset, which makes new tokens).
set -euo pipefail
PROJECT="${PROJECT:-forcad}"

tokens=$(docker exec "${PROJECT}-ticker-1" python3 /app/scripts/print_tokens.py)
echo "$tokens" | while IFS=: read -r name token; do
  [ -n "$name" ] && [ -n "$token" ] || continue
  box="adlab-${name}-1"
  if docker inspect "$box" >/dev/null 2>&1; then
    printf '%s\n' "$token" | docker exec -i "$box" sh -c 'cat > /config/team-token && chown abc:abc /config/team-token && chmod 600 /config/team-token'
    echo "  $name -> $box"
  else
    echo "  !! no box for team '$name' (expected $box)"
  fi
done
echo "also keep a copy for the rules cards:"
echo "$tokens"
