#!/usr/bin/env bash
# Run in a sample app directory. Remove a line once that version is on Packagist.
set -euo pipefail

from_1x() {
    composer config "repositories.$2" "{\"type\":\"vcs\",\"url\":\"https://github.com/$1\",\"no-api\":true}"
    composer require --no-update "$2:1.x-dev as $3"
}

from_1x bearsunday/BEAR.Package bear/package 1.28.0
from_1x bearsunday/BEAR.Resource bear/resource 1.37.1
from_1x ray-di/Ray.MediaQuery ray/media-query 1.2.1
