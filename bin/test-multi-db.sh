#!/usr/bin/env bash

set -u

WORKING_DIR="$(dirname "$(dirname "$(realpath "$0")")")"
cd "${WORKING_DIR}" || exit $?

DOCKER_COMPOSE="${DOCKER_COMPOSE:-docker compose}"
POSTGRES_VERSIONS=(15 16 17 18 19)

cleanup() {
  ${DOCKER_COMPOSE} down
}
trap cleanup EXIT

EXIT_CODE=0

# Run SQLite
echo 'Run tests for SQLite'
if ! composer run test; then
  EXIT_CODE=1
fi

# Run PostgreSQL versions
echo 'Starting PostgreSQL containers'
if ! ${DOCKER_COMPOSE} up -d --wait --wait-timeout 120; then
  exit 1
fi

for version in "${POSTGRES_VERSIONS[@]}"; do
  port_var="POSTGRES_${version}_PORT"
  port="${!port_var:-543${version}}"

  echo "Run tests for Postgres ${version} (port ${port})"
  if ! DATABASE_URL="pdo-pgsql://postgres:123@127.0.0.1:${port}/views-sync" composer run test; then
    EXIT_CODE=1
  fi
done

exit "${EXIT_CODE}"
