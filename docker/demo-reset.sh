#!/usr/bin/env bash
#
# Resets the public demo. Run on the host:
#
#   docker/demo-reset.sh
#
# WARNING: destructive. The demo database is rebuilt from the seed.
#
# Exit 1: the rebuild failed and the app stays stopped; run it again.
# Exit 2: the app runs on the new database but old pages may remain; only clear the caches again.
set -euo pipefail
cd "$(dirname "$0")/.."

compose() { docker compose -f docker-compose.yml -f docker-compose.demo.yml "$@"; }

# A reseed left over from an interrupted run would rebuild the database under this one.
docker rm -f bemart-demo-reseed >/dev/null 2>&1 || true

# No request may see the seed's default admin password, or carry a session into the new database.
compose stop app
compose run --rm -T --no-deps --name bemart-demo-reseed --entrypoint /app/docker/demo-reseed.sh app
# A new container: sessions and the files the admin screens wrote go with the old one.
compose up -d --no-deps --force-recreate app

for attempt in 1 2 3 4 5; do
    if compose exec -T app php bin/clear-caches.php; then
        exit 0
    fi

    echo "demo-reset: clearing the caches failed (attempt ${attempt})" >&2
    if [ "${attempt}" -lt 5 ]; then sleep 60; fi
done

exit 2
