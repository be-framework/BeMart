#!/usr/bin/env bash
# Take libraries that are not on Packagist yet from their 1.x branches, for the browser build.
# Remove a line once that version is released. Then run `composer update` for these packages only.
set -euo pipefail

from_1x() {
    composer config "repositories.$2" "{\"type\":\"vcs\",\"url\":\"https://github.com/$1\",\"no-api\":true}"
    composer require --no-update "$2:1.x-dev as $3"
}

from_1x bearsunday/BEAR.Package bear/package 1.28.0
from_1x bearsunday/BEAR.Resource bear/resource 1.37.1
from_1x ray-di/Ray.MediaQuery ray/media-query 1.2.1
