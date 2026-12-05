#!/bin/sh
set -eu
cd "$(dirname "$0")"

mode=${1:-}
case "$mode" in
    dev|deploy) shift ;;
    *)
        printf 'Usage: %s {dev|deploy} [init|compose command ...]\n' "$0" >&2
        exit 2
        ;;
esac

# Override per clone when running multiple copies of the same mode.
project=${MAINTORA_PROJECT:-maintora}-$mode
env_file=.env.$mode
if [ ! -f "$env_file" ]; then
    umask 077
    temp_env=$(mktemp "$env_file.XXXXXX")
    trap 'rm -f "$temp_env"' EXIT HUP INT TERM
    app_key=$(openssl rand -base64 32)
    jwt_secret=$(openssl rand -hex 32)
    db_password=$(openssl rand -hex 32)
    postgres_password=$(openssl rand -hex 32)
    sed -e "s|^APP_KEY=$|APP_KEY=base64:$app_key|" \
        -e "s|^JWT_SECRET=$|JWT_SECRET=$jwt_secret|" \
        -e "s|^DB_PASSWORD=$|DB_PASSWORD=$db_password|" \
        -e "s|^POSTGRES_PASSWORD=$|POSTGRES_PASSWORD=$postgres_password|" \
        "$env_file.example" > "$temp_env"
    if ln "$temp_env" "$env_file" 2>/dev/null; then
        printf 'Created %s\n' "$env_file"
    elif [ ! -f "$env_file" ]; then
        printf 'Could not create %s\n' "$env_file" >&2
        exit 1
    fi
    rm -f "$temp_env"
    trap - EXIT HUP INT TERM
fi

if [ "${1:-}" = init ]; then
    exit 0
fi

if [ "$mode" = dev ]; then
    if [ "$#" -eq 0 ]; then
        docker compose --project-name "$project" --env-file "$env_file" \
            -f docker-compose.yml -f docker-compose.dev.yml up -d --build --wait --wait-timeout 180
        set -- watch --no-up
    fi
    set -- -f docker-compose.dev.yml "$@"
elif [ "$#" -eq 0 ]; then
    set -- up -d --build --wait --wait-timeout 180
fi

exec docker compose --project-name "$project" --env-file "$env_file" -f docker-compose.yml "$@"
