#!/usr/bin/env bash
# Local development on Linux or macOS: starts a private MariaDB and PHP's web server.
# Same behaviour as tools/dev.ps1 (Windows).
#   tools/dev.sh          # database + site on http://127.0.0.1:8080
#   tools/dev.sh --test   # database + automated tests
#   tools/dev.sh --stop   # stop the local database
# Needs PHP 8.1+ with pdo_mysql and mbstring, and MariaDB (e.g. apt install php-cli php-mysql php-mbstring mariadb-server).
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
local_dir="$root/.local"
data="$local_dir/db"
port=3307
socket="$local_dir/mysqld.sock"
pidfile="$local_dir/mysqld.pid"

for tool in php mariadbd mariadb mariadb-admin mariadb-install-db; do
    command -v "$tool" >/dev/null || { echo "$tool is not installed." >&2; exit 1; }
done

db_ping() { mariadb-admin --protocol=tcp -h 127.0.0.1 -P "$port" -u root ping >/dev/null 2>&1; }

if [[ "${1:-}" == "--stop" ]]; then
    if db_ping; then mariadb-admin --protocol=tcp -h 127.0.0.1 -P "$port" -u root shutdown; fi
    exit 0
fi

mkdir -p "$local_dir"
# mariadbd refuses to run as root unless told to.
user_args=()
if [[ "$(id -u)" == 0 ]]; then user_args=(--user=root); fi

if [[ ! -d "$data/mysql" ]]; then
    # Local-only database: it listens on 127.0.0.1 and holds test data.
    mariadb-install-db "${user_args[@]}" --datadir="$data" --auth-root-authentication-method=normal >/dev/null
fi
if ! db_ping; then
    mariadbd "${user_args[@]}" --datadir="$data" --port="$port" --bind-address=127.0.0.1 \
        --socket="$socket" --pid-file="$pidfile" --log-error="$local_dir/mariadb.log" >/dev/null 2>&1 &
    for _ in $(seq 30); do db_ping && break; sleep 0.5; done
fi
db_ping || { echo "The local database did not start. See $local_dir/mariadb.log" >&2; exit 1; }
mariadb --protocol=tcp -h 127.0.0.1 -P "$port" -u root \
    -e 'CREATE DATABASE IF NOT EXISTS savion CHARACTER SET utf8mb4; CREATE DATABASE IF NOT EXISTS savion_test CHARACTER SET utf8mb4;'

php_args=(-d display_errors=0 -d log_errors=1 -d "error_log=$local_dir/php-errors.log")

if [[ "${1:-}" == "--test" ]]; then
    SAVION_TEST_DB_PORT="$port" exec php "${php_args[@]}" "$root/tests/run.php"
fi

config="$root/public/config/config.php"
if [[ ! -f "$config" ]]; then
    mkdir -p "$(dirname "$config")"
    key="$(php -r 'echo bin2hex(random_bytes(24));')"
    cat > "$config" <<EOF
<?php
return [
    'db' => ['host' => '127.0.0.1', 'port' => $port, 'name' => 'savion', 'user' => 'root', 'password' => ''],
    'setup_key' => '$key',
    'require_https' => false,
];
EOF
fi
echo "Site: http://127.0.0.1:8080   Setup key: see public/config/config.php"
exec php "${php_args[@]}" -S 127.0.0.1:8080 -t "$root/public" "$root/tools/router.php"
