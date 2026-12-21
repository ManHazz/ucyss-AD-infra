#!/bin/bash
# PLACEHOLDER: replace this with the command that starts your service.
#
# rules:
#   - it must run in the foreground (no daemonizing, no "&")
#   - use `exec` for the final command so restart-service can kill it
#   - listen on 0.0.0.0:${SERVICE_PORT:-8000}
#
# example for a python app:
#   cd /opt/services/app
#   exec python3 app.py
#
# until you add one, this just keeps the slot alive so s6 doesnt spin.

echo "[$(date)] no service installed yet, see /opt/services/README.md"
exec sleep infinity
