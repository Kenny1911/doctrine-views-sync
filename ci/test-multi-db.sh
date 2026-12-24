#!/usr/bin/env bash

set -u

WORKING_DIR="$(dirname "$(dirname "$(realpath "$0")")")"
cd "${WORKING_DIR}" || exit $?

DOCKER_COMPOSE="${DOCKER_COMPOSE:-docker compose}"
COMPOSE_FILE="${WORKING_DIR}/ci/docker-compose.yml"
POSTGRES_VERSIONS=(15 16 17 18 19)
MYSQL_TARGETS=(
  "8.4:${MYSQL_84_PORT:-33084}"
  "9.7:${MYSQL_97_PORT:-33097}"
  "26.10:${MYSQL_2610_PORT:-33026}"
)

cleanup() {
  ${DOCKER_COMPOSE} --project-directory "${WORKING_DIR}" -f "${COMPOSE_FILE}" down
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
if ! ${DOCKER_COMPOSE} --project-directory "${WORKING_DIR}" -f "${COMPOSE_FILE}" up -d --wait --wait-timeout 120; then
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

# Run MySQL versions
for target in "${MYSQL_TARGETS[@]}"; do
  IFS=':' read -r version port <<< "${target}"

  echo "Run tests for MySQL ${version} (port ${port})"
  if ! DATABASE_URL="pdo-mysql://mysql:123@127.0.0.1:${port}/views-sync" composer run test; then
    EXIT_CODE=1
  fi
done

exit "${EXIT_CODE}"
