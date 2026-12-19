#!/usr/bin/env bash
# Builds the app the suite runs against: a new app made from the official
# middleware skeleton (mezzio/mezzio-skeleton) with the laminas-view templates
# its installer offers, plus the test app of this pack (site/): the login form
# of the session authentication, role-based access, flash messages, security
# tokens on every form, and the album pages of the official getting-started
# tutorial (a list in pages, add, edit, delete with a confirmation), built
# with the form, input filter, validator, database and paginator components.
# A DDEV project of type php with the public docroot (DDEV has no project type
# of its own for this framework), on the project's MariaDB.
#
# Settings (environment variables, all optional):
#   PROJECT_NAME       the DDEV project name                      (default laminassteps)
#   SITE_DIR           the project folder                         (default a new temporary folder)
#   PHP_VERSION        the PHP of the web container               (default 8.4)
#   SKELETON_VERSION   the skeleton release                       (default 3.19.0)
#   ACCOUNT_PASSWORD   the password of the accounts below         (default the workspace's shared test password)
#   ENVIRONMENT        production or development                  (default production)
#   ACCOUNTS_ONLY      1: build nothing, make the accounts of the app in SITE_DIR again
#   COUNTS_ONLY        1: build nothing, print what the app holds (accounts, albums), to compare runs
#   MEMORY_LIMIT       the memory cap of each container           (default 1g; "" for none)
#
# The accounts are configuration: this script creates them and cucumber.js names
# them; the features never create or delete users.
#   administrator  administrator@example.com  may add, edit and delete albums
#   editor         editor@example.com         may add and edit albums
#   viewer         viewer@example.com         may only read the list
#
# Only the open-source packages of the framework are installed: no paid
# package, no trial, no sign-in to any service.
set -euo pipefail

PROJECT_NAME="${PROJECT_NAME:-laminassteps}"
PHP_VERSION="${PHP_VERSION:-8.4}"
SKELETON_VERSION="${SKELETON_VERSION:-3.19.0}"
ENVIRONMENT="${ENVIRONMENT:-production}"
MEMORY_LIMIT="${MEMORY_LIMIT-1g}"
REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
SITE_DIR="${SITE_DIR:-$(mktemp -d)}"

case "$ENVIRONMENT" in
  production|development) ;;
  *) echo "ENVIRONMENT must be production or development, not \"$ENVIRONMENT\"." >&2; exit 1 ;;
esac

# The accounts (see the header). The password goes to the container in a file
# only its owner reads, never on a command line; the script that reads it
# hashes it the way the login form checks it.
write_accounts() {
  if [ -n "${ACCOUNT_PASSWORD:-}" ]; then
    (umask 077; printf '%s\n' "$ACCOUNT_PASSWORD" > data/.webship-test-password)
    ddev exec env WEBSHIP_TEST_PASSWORD_FILE=data/.webship-test-password php bin/webship-test-users.php add < /dev/null
    rm -f data/.webship-test-password
  else
    ddev exec php bin/webship-test-users.php add < /dev/null
  fi
}

mkdir -p "$SITE_DIR"
cd "$SITE_DIR"

if [ "${ACCOUNTS_ONLY:-}" = "1" ]; then
  write_accounts
  exit 0
fi
if [ "${COUNTS_ONLY:-}" = "1" ]; then
  ddev exec php bin/webship-test-users.php counts < /dev/null
  exit 0
fi

# Node.js 24, the line of the Webship Workspace (the app itself needs none).
ddev config --project-type=php --docroot=public --project-name="$PROJECT_NAME" --php-version="$PHP_VERSION" --nodejs-version=24 --webserver-type=nginx-fpm
if [ -n "$MEMORY_LIMIT" ]; then
  cat > .ddev/docker-compose.memory.yaml <<YAML
# The memory cap of the containers of this project.
services:
  web:
    mem_limit: ${MEMORY_LIMIT}
  db:
    mem_limit: ${MEMORY_LIMIT}
YAML
fi
ddev start -y < /dev/null

# The official skeleton, with Composer in the web container. A scripted install
# takes the installer's defaults (the service manager and the FastRoute router);
# the laminas-view templates its installer offers come from the same release.
ddev exec "rm -rf /tmp/skeleton /tmp/skeleton-installer \
  && composer create-project --no-interaction --no-progress mezzio/mezzio-skeleton:${SKELETON_VERSION} /tmp/skeleton \
  && composer create-project --no-interaction --no-progress --no-install --no-scripts mezzio/mezzio-skeleton:${SKELETON_VERSION} /tmp/skeleton-installer \
  && cp -a /tmp/skeleton/. /var/www/html/ \
  && cd /var/www/html \
  && R=/tmp/skeleton-installer/src/MezzioInstaller/Resources/templates/laminas-view \
  && mkdir -p templates/app templates/error templates/layout \
  && cp \$R/404.phtml \$R/error.phtml templates/error/ \
  && cp \$R/layout.phtml templates/layout/default.phtml \
  && cp \$R/home-page.phtml templates/app/home-page.phtml \
  && rm -rf /tmp/skeleton /tmp/skeleton-installer" < /dev/null

# The packages of the test app, from the framework's own projects. The
# laminas-view renderer line the installer offers (2.x) takes the template
# contract 2.x, so Composer may change the skeleton's locked packages (-W).
ddev composer require --no-interaction --no-progress -W \
  mezzio/mezzio-laminasviewrenderer:^2.19 \
  mezzio/mezzio-session-ext mezzio/mezzio-flash mezzio/mezzio-csrf \
  mezzio/mezzio-authentication-session mezzio/mezzio-authorization-rbac \
  laminas/laminas-form laminas/laminas-i18n laminas/laminas-db laminas/laminas-paginator laminas/laminas-paginator-adapter-laminasdb < /dev/null

# The test app (site/ of this pack), wired into the skeleton's pipeline, routes,
# config and layout.
cp -a "$REPO_DIR/site/." .
ddev exec php bin/webship-test-install.php < /dev/null
ddev exec "mysql -udb -pdb db < data/webship-test-schema.sql" < /dev/null
write_accounts

# A test app behaves like a live one: production mode (no development config,
# no debug page) with the merged config cached; development mode shows the
# debug page of an error.
if [ "$ENVIRONMENT" = "production" ]; then
  ddev composer development-disable < /dev/null
  cat > config/autoload/webship-test-cache.local.php <<'PHP'
<?php

// Production: the merged config is cached (development mode turns the cache off).
return [\Laminas\ConfigAggregator\ConfigAggregator::ENABLE_CACHE => true];
PHP
else
  ddev composer development-enable < /dev/null
fi
ddev composer clear-config-cache < /dev/null

SITE_URL="$(ddev describe -j | python3 -c "import json,sys; print(json.load(sys.stdin)['raw']['primary_url'])")"
if [ -n "${GITHUB_ENV:-}" ]; then
  echo "LAUNCH_URL=$SITE_URL" >> "$GITHUB_ENV"
fi
FRAMEWORK="$(ddev composer show mezzio/mezzio 2>/dev/null | awk '$1 == "versions" {print $NF}' || true)"
echo "Built the skeleton ${SKELETON_VERSION} (framework ${FRAMEWORK:-unknown}) at $SITE_URL ($ENVIRONMENT)"
