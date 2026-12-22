#!/usr/bin/env bash
# installs docker engine + compose plugin inside WSL2 Ubuntu (no docker desktop).
# follows docs.docker.com/engine/install/ubuntu (apt repository method)
# and learn.microsoft.com/windows/wsl/systemd. run inside ubuntu:
#   bash scripts/install-docker-wsl.sh
set -euo pipefail

if ! grep -qi microsoft /proc/version; then
  echo "this script is meant for WSL2 ubuntu"; exit 1
fi

echo "== 1. remove conflicting packages (fine if none are installed)"
pkgs=$(dpkg --get-selections docker.io docker-compose docker-compose-v2 docker-doc docker-buildx podman-docker containerd runc 2>/dev/null | cut -f1 || true)
[ -n "$pkgs" ] && sudo apt remove -y $pkgs || echo "none"

echo "== 2. add docker's apt repository"
sudo apt update
sudo apt install -y ca-certificates curl
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
sudo tee /etc/apt/sources.list.d/docker.sources >/dev/null <<EOF
Types: deb
URIs: https://download.docker.com/linux/ubuntu
Suites: $(. /etc/os-release && echo "${UBUNTU_CODENAME:-$VERSION_CODENAME}")
Components: stable
Architectures: $(dpkg --print-architecture)
Signed-By: /etc/apt/keyrings/docker.asc
EOF
sudo apt update

echo "== 3. install engine, buildx and compose plugin"
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin

echo "== 4. let $USER run docker without sudo"
getent group docker >/dev/null || sudo groupadd docker
sudo usermod -aG docker "$USER"

echo "== 5. systemd (so dockerd starts automatically)"
if [ "$(ps -p 1 -o comm=)" = "systemd" ]; then
  sudo systemctl enable --now docker containerd
  echo "systemd already on, docker started"
  NEED_RESTART=0
else
  if ! grep -q '^systemd=true' /etc/wsl.conf 2>/dev/null; then
    printf '[boot]\nsystemd=true\n' | sudo tee -a /etc/wsl.conf >/dev/null
  fi
  sudo systemctl enable docker containerd 2>/dev/null || true
  NEED_RESTART=1
fi

echo
echo "done."
if [ "$NEED_RESTART" = 1 ]; then
  echo "systemd was just enabled. in powershell run:  wsl --shutdown"
  echo "then reopen ubuntu and run:  docker run hello-world"
else
  echo "close and reopen ubuntu (for the docker group), then:  docker run hello-world"
fi
