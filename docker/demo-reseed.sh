#!/usr/bin/env bash
#
# Rebuilds the demo database from the seed. docker/demo-reset.sh runs it while the app is stopped.
#
# WARNING: destructive. setup-db.sh DROPs the target database.
set -euo pipefail
cd /app

# shellcheck source=docker/seed.sh
. docker/seed.sh

wait_for_mysql demo-reseed
bemart_seed demo-reseed

echo "demo-reseed: products=$(mysql_db "$DB_NAME" -N -e 'SELECT COUNT(*) FROM dtb_product') customers=$(mysql_db "$DB_NAME" -N -e 'SELECT COUNT(*) FROM dtb_customer') orders=$(mysql_db "$DB_NAME" -N -e 'SELECT COUNT(*) FROM dtb_order')"
