#!/usr/bin/env bash
#
# Rebuilds the demo database from the seed, then drops what was cached from the old one.
#
#   docker compose -f docker-compose.yml -f docker-compose.demo.yml exec -T app docker/demo-reset.sh
#
# WARNING: destructive. setup-db.sh DROPs the target database.
set -euo pipefail
cd /app

# shellcheck source=docker/seed.sh
. docker/seed.sh

wait_for_mysql demo-reset
bemart_seed demo-reset

# The rebuilt database hands out the same ids again, so an old session would belong to someone else.
rm -f /tmp/sess_*
# What the admin screens write outside the database.
rm -f var/tmp/maintenance-mode.flag var/tmp/customize-assets-*.json var/tmp/security-config.json

php bin/clear-caches.php

echo "demo-reset: products=$(mysql_db "$DB_NAME" -N -e 'SELECT COUNT(*) FROM dtb_product') customers=$(mysql_db "$DB_NAME" -N -e 'SELECT COUNT(*) FROM dtb_customer') orders=$(mysql_db "$DB_NAME" -N -e 'SELECT COUNT(*) FROM dtb_order')"
