#!/usr/bin/env bash
# The deploy workflow uploads a release to the server and runs this script inside it.
# The script makes the release the running version. If a step fails, the previous version stays.
#
#   public_html/...                          the public files and an index.php that loads the release
#   integrando-<environment>/releases/...    the running release and the one before it
#   integrando-<environment>/current         a link to the running release
#   integrando-<environment>/storage         the logs and private files that all releases share
#
# The logs of the workflow are public. They get only the lines of say, and deploy.log gets the rest.
set -euo pipefail
umask 077

# When the connection to GitHub drops, the script still finishes.
trap '' HUP PIPE

release=$(cd "$(dirname "$0")/.." && pwd)
app=$(dirname "$(dirname "$release")")
site=$(dirname "$app")
environment=${app##*/integrando-}

mkdir -p "$app/storage/app/private" "$app/storage/logs"
exec 3>&1 >> "$app/storage/logs/deploy.log" 2>&1

say() {
    echo "$(date '+%F %T') $*"
    echo "$*" >&3 || true
}

fail() {
    say "$*"
    exit 1
}

config() {
    "$release/php" -r '
        $value = require $argv[1];
        foreach (explode(".", $argv[2]) as $key) { $value = $value[$key]; }
        echo $value;
    ' "$release/bootstrap/cache/config.php" "$1"
}

status() {
    curl -s -m 20 -o /dev/null -w '%{http_code}' "$1" || true
}

activate() {
    local file
    # Old built files stay for a while, because a page that is already open may still load them.
    (cd "$1/public" && find . -type f ! -path ./index.php -print0) | while IFS= read -r -d '' file; do
        install -D -m 644 "$1/public/$file" "$public/$file.new"
        mv -f "$public/$file.new" "$public/$file"
    done

    # The file names the release, so PHP never mixes the cached code of two releases.
    cat > "$public/index.php.new" << PHP
<?php

header('X-Release: ${1##*/}');

require '$1/public/index.php';
PHP
    chmod 644 "$public/index.php.new"
    mv -f "$public/index.php.new" "$public/index.php"

    ln -sfn "$1" "$app/current.new"
    mv -Tf "$app/current.new" "$app/current"
}

activated=
undo() {
    trap - EXIT
    set +e
    if [ -z "$activated" ]; then
        say "The deploy stopped before it changed the site. The details are in storage/logs/deploy.log on the server."
    elif [ -n "$previous" ]; then
        activate "$previous"
        say "The previous version is back. The details are in storage/logs/deploy.log on the server."
    else
        rm -f "$public/index.php" "$public/.htaccess" "$app/current"
        say "There is no previous version, so the site is empty. The details are in storage/logs/deploy.log on the server."
    fi
    exit 1
}
trap undo EXIT

exec 9> "/tmp/integrando-deploy-$UID.lock"
flock -w 600 9 || fail "Another deploy is still running."
previous=$(readlink "$app/current" || true)

say "Preparing the release."
cd "$release"
rm -rf storage/app storage/logs
ln -s "$app/storage/app" "$app/storage/logs" storage/
./php artisan optimize

url=$(config app.url)
url=${url%/}
origin=$(grep -oE '^https?://[^/]+' <<< "$url")
public=$site/public_html${url#"$origin"}

[ "$(config app.env)" = "$environment" ] || fail "APP_ENV in ENV_FILE is not $environment."
[ -z "$(config app.debug)" ] || fail "APP_DEBUG in ENV_FILE is not false. Error pages would show passwords."
prefix=$(config database.connections.mysql.prefix)
if [ "$environment" = production ]; then
    [ -z "$prefix" ] || fail "ENV_FILE has a DB_PREFIX. The live site would use the tables of staging."
else
    [ -n "$prefix" ] || fail "ENV_FILE has no DB_PREFIX. Staging would use the tables of the live site."
fi
# A site may have only an .htaccess here that sends every address to another folder.
if [ -e "$public/index.html" ] \
    || { [[ -e $public/index.php || -e $public/.htaccess ]] && ! grep -qsF "'$app/releases/" "$public/index.php"; }; then
    fail "The public folder has another site. Move its files away first."
fi

say "Updating the tables."
./php artisan migrate --force

say "Publishing."
activated=yes
activate "$release"

# The web server may keep the old index.php for a minute.
for _ in {1..18}; do
    page=$(curl -s -i -m 20 "$url/" | tr -d '\r' || true)
    grep -qix "x-release: ${release##*/}" <<< "$page" && break
    sleep 5
done
grep -qix "x-release: ${release##*/}" <<< "$page" || fail "The site does not load the new version. It answers $(status "$url/")."
[ "$(status "$url/")" = 200 ] || fail "The home page of the new version answers $(status "$url/")."

[[ $page =~ build/assets/[^\"]+\.js && $(status "$url/${BASH_REMATCH[0]}") = 200 ]] || fail "The browser can't load the built files."

for private in "$url"/{.env,artisan,vendor/autoload.php,storage/logs/deploy.log} "$origin/${app##*/}/current/.env"; do
    [ "$(status "$private")" != 200 ] || fail "A private file can be opened in a browser."
done

trap - EXIT
say "The new version is running."

find "$public/build" -type f -mtime +30 -delete
# The names start with the time, and a newer release may be waiting for this deploy to end.
for other in "$app/releases"/*; do
    if [[ $other < $release && $other != "$previous" ]]; then
        rm -rf "$other"
    fi
done

add_task() {
    local tasks task="* * * * * cd $app/current && ./php artisan schedule:run > /dev/null 2>&1"
    # The list has the tasks of both sites, so only a list that is really empty may be written from zero.
    tasks=$(crontab -l) || [[ $(crontab -l 2>&1) == *"no crontab for"* ]] || return 1
    grep -qxF "$task" <<< "$tasks" || printf '%s\n' ${tasks:+"$tasks"} "$task" | crontab -
}
add_task || say "::warning::The server did not confirm the scheduled task, so emails may stay in the queue."
