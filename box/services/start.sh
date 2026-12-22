#!/bin/bash
# starts the shop on 0.0.0.0:${SERVICE_PORT:-59972}
#
# it must run in the foreground, and the final command uses `exec`
# so restart-service can kill it.

cd /opt/services/shop || exit 1

# db + sessions are private; uploads must be servable
mkdir -p -m 700 data data/sessions
mkdir -p public/uploads

# php's built-in server is single-threaded; a browser's parallel/preconnect
# connections stall each other (uploads hang, pages feel flaky, and it buckles
# under several attacking teams). workers let it handle concurrent requests.
# schema on first run, then rotate the admin password
php bin/bootstrap.php

exec env PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-8}" \
    php -d upload_max_filesize=8M -d post_max_size=16M \
    -S "0.0.0.0:${SERVICE_PORT:-59972}" -t public public/index.php
