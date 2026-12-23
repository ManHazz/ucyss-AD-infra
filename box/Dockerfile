# team box: xfce desktop in the browser + the team's vulnerable service
FROM lscr.io/linuxserver/webtop:debian-xfce

# tools players need. the game network has no internet, so bake everything in here.
RUN apt-get update && apt-get install -y --no-install-recommends \
      python3 python3-pip python3-venv python3-requests \
      curl wget git vim nano tmux jq sqlite3 \
      firefox-esr xfce4-terminal \
      netcat-openbsd nmap iproute2 iptables \
      php-cli php-sqlite3 \
    && rm -rf /var/lib/apt/lists/*

# players should land in firefox, not the base-image chromium (its file
# picker is broken in this container). firefox-esr uses its own gtk dialog.
RUN update-alternatives --set x-www-browser /usr/bin/firefox-esr || true \
    && update-alternatives --set gnome-www-browser /usr/bin/firefox-esr || true

# init scripts, the service runner, helper commands, desktop shortcuts
COPY root/ /

# the service code. /opt/services is a volume per team, docker seeds it
# from here the first time the volume is created.
COPY services/ /opt/services/

RUN chmod 755 /custom-cont-init.d/* /custom-services.d/* /usr/local/bin/* \
    && chown -R root:root /custom-cont-init.d /custom-services.d \
    && chmod +x /opt/services/start.sh \
    && chown -R 1000:1000 /opt/services
