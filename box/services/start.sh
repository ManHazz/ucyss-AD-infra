#!/bin/bash
# starts the shop on 0.0.0.0:${SERVICE_PORT:-59972}
#
# it must run in the foreground, and the final command uses `exec`
# so restart-service can kill it.

cd /opt/services/shop || exit 1

# database, sessions and uploads live here (private to the service user)
mkdir -p -m 700 data data/sessions public/uploads

# creates the schema on first run, then rotates the admin password
php bin/bootstrap.php

exec php -S "0.0.0.0:${SERVICE_PORT:-59972}" -t public public/index.php
