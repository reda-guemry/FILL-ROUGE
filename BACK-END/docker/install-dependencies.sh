p#!/bin/sh
set -eu

# Composer reports a failed download with exit code 100.
for attempt in 1 2 3; do
    status=0
    composer install --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist "$@" || status=$?
    case "$status" in
        0) exit 0 ;;
        100) if [ "$attempt" -lt 3 ]; then sleep "$attempt"; fi ;;
        *) exit "$status" ;;
    esac
done

exit "$status"
