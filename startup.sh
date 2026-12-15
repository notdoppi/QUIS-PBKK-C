#!/bin/bash
set -euo pipefail

cd /home/site/wwwroot

if [[ -n "${TIKETIN_SQLITE_PATH:-}" ]]; then
    data_dir=$(dirname "$TIKETIN_SQLITE_PATH")
    mkdir -p "$data_dir"
    if ! runuser -u www-data -- test -w "$data_dir"; then
        chown www-data:www-data "$data_dir"
        chmod 0750 "$data_dir"
    fi
    if [[ ! -f "$TIKETIN_SQLITE_PATH" ]]; then
        staged_db=$(runuser -u www-data -- mktemp "${TIKETIN_SQLITE_PATH}.XXXXXX")
        trap 'rm -f -- "$staged_db"' EXIT
        TIKETIN_SQLITE_PATH="$staged_db" runuser -u www-data -- php spark migrate --all
        TIKETIN_SQLITE_PATH="$staged_db" runuser -u www-data -- php spark db:seed TiketinSeeder
        runuser -u www-data -- mv -- "$staged_db" "$TIKETIN_SQLITE_PATH"
        trap - EXIT
    else
        runuser -u www-data -- php spark migrate --all
    fi
fi

cp default.conf /etc/nginx/sites-available/default
nginx -t
service nginx reload
