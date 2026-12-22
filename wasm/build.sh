#!/usr/bin/env bash
# Builds the app that runs in the browser: wasm/dist/. Run in CI on a clean checkout.
# It overwrites var/sql, composer.json, composer.lock and moves public/assets/idea-store.
set -euo pipefail
cd "$(dirname "$0")/.."

origin="${WASM_ORIGIN:-https://be-framework.github.io}"

# Unreleased libraries from their 1.x branches. The lock keeps every other package as it is.
.github/scripts/unreleased-libs.sh
# The compiler reads the #[Alps] attribute class, so api-doc must be installed without dev.
composer require --no-update bear/api-doc:1.x
# The phar ships vendor/my-vendor/be-mart-be, so be/ is copied, not symlinked.
sed -i.bak 's/"symlink": true/"symlink": false/' composer.json && rm composer.json.bak
composer update bear/package bear/resource ray/media-query bear/api-doc my-vendor/be-mart-be --no-install --no-scripts --no-interaction --no-progress

# SQLite database, and the queries in SQLite syntax over var/sql (MySQL).
python3 wasm/db/build.py
python3 wasm/db/translate-sql.py var/sql wasm/build/sql var/db/wasm.sqlite3
python3 wasm/db/check-sql.py wasm/build/sql var/db/wasm.sqlite3
cp wasm/build/sql/*.sql var/sql/

# The images are served as files, not from app.phar (GitHub caps a file at 100 MB).
mkdir -p wasm/stage
mv public/assets/idea-store wasm/stage/idea-store

composer install --no-dev --no-interaction --prefer-dist --no-progress
# The demo in the browser has no CDN, and the Fastly API client is 23 MB of every visitor's download.
rm -rf vendor/fastly
# bear/devtools 1.9 ships a dangling symlink the phar builder cannot read.
find vendor -type l ! -exec test -e {} \; -delete
mkdir -p var/tmp var/log
env -i PATH="$PATH" HOME="$HOME" WASM_ORIGIN="$origin" php bin/compile-wasm.php

cd wasm
npm ci
ORIGIN="$origin" npm run smoke
npm run build
