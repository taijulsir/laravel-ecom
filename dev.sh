#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")" && pwd)"
DATA="$ROOT/.data"
PHP="$ROOT/.tools/php/bin/php"
MYSQL_PORT=3407
REDIS_PORT=6390
export PATH="$ROOT/.tools/php/bin:$PATH"
export COMPOSER_HOME="$ROOT/.tools/composer"

running() { [ -f "$DATA/run/$1.pid" ] && kill -0 "$(cat "$DATA/run/$1.pid")" 2>/dev/null; }

start_process() {
    local name=$1 dir=$2
    shift 2
    running "$name" && return 0
    (
        cd "$dir" || exit 1
        nohup "$@" >"$DATA/logs/$name.log" 2>&1 &
        echo $! >"$DATA/run/$name.pid"
    )
    echo "started $name"
}

stop_process() {
    running "$1" || { rm -f "$DATA/run/$1.pid"; return 0; }
    local pid
    pid="$(cat "$DATA/run/$1.pid")"
    kill "$pid"
    for _ in $(seq 1 60); do kill -0 "$pid" 2>/dev/null || break; sleep 0.5; done
    rm -f "$DATA/run/$1.pid"
    echo "stopped $1"
}

services_up() {
    mkdir -p "$DATA/run" "$DATA/logs" "$DATA/redis"
    chmod 700 "$DATA"
    if [ ! -d "$DATA/mysql" ]; then
        mysqld --no-defaults --initialize-insecure --datadir="$DATA/mysql" --log-error="$DATA/logs/mysql-init.log"
    fi
    start_process mysql "$ROOT" mysqld --no-defaults --datadir="$DATA/mysql" --port=$MYSQL_PORT \
        --bind-address=127.0.0.1 --socket="$DATA/run/mysql.sock" --mysqlx=OFF
    start_process redis "$ROOT" redis-server --port $REDIS_PORT --bind 127.0.0.1 --dir "$DATA/redis" --appendonly yes --save ""
    for _ in $(seq 1 60); do
        [ -S "$DATA/run/mysql.sock" ] && redis-cli -p $REDIS_PORT ping >/dev/null 2>&1 && return 0
        sleep 0.5
    done
    echo "services failed to start; see $DATA/logs" >&2
    return 1
}

case "${1:-}" in
    services) services_up ;;
    up)
        services_up
        start_process api "$ROOT/backend" "$PHP" artisan serve --host=127.0.0.1 --port=8000 --no-reload
        start_process horizon "$ROOT/backend" "$PHP" artisan horizon
        start_process scheduler "$ROOT/backend" "$PHP" artisan schedule:work
        start_process web "$ROOT/frontend" node node_modules/vite/bin/vite.js --host 127.0.0.1 --port 5173 --strictPort
        echo "Storefront http://127.0.0.1:5173  Admin http://127.0.0.1:5173/admin  API docs http://127.0.0.1:8000/docs/api"
        ;;
    down)
        for name in web scheduler horizon api redis mysql; do stop_process "$name"; done
        ;;
    status)
        for name in mysql redis api horizon scheduler web; do
            running "$name" && echo "$name: running" || echo "$name: stopped"
        done
        ;;
    php) shift; cd "$ROOT/backend" && exec "$PHP" "$@" ;;
    artisan) shift; cd "$ROOT/backend" && exec "$PHP" artisan "$@" ;;
    composer) shift; cd "$ROOT/backend" && exec "$PHP" "$ROOT/.tools/bin/composer.phar" "$@" ;;
    *) echo "usage: ./dev.sh {services|up|down|status|artisan|composer|php}" >&2; exit 1 ;;
esac
