#!/usr/bin/env bash
# one-time setup on a fresh Ubuntu 24.04 Azure VM. run with sudo.
set -euo pipefail

apt-get update
apt-get install -y ca-certificates curl git openssl python3

# docker engine + compose plugin (official convenience script)
if ! command -v docker >/dev/null; then
  curl -fsSL https://get.docker.com | sh
fi

# let the login user run docker without sudo (re-login after this)
if [ -n "${SUDO_USER:-}" ]; then
  usermod -aG docker "$SUDO_USER"
fi

echo
echo "done. log out and back in, then:"
echo "  ./scripts/gen-env.sh && nano .env"
echo "  docker compose up -d --build"
