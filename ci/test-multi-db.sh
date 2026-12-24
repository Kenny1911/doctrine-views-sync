#!/usr/bin/env bash

set -euo pipefail

WORKING_DIR="$(dirname "$(dirname "$(realpath "$0")")")"
cd "${WORKING_DIR}"

DOCKER_COMPOSE="${DOCKER_COMPOSE:-docker compose}"
COMPOSE_FILE="${WORKING_DIR}/ci/docker-compose.yml"

compose() {
  ${DOCKER_COMPOSE} --project-directory "${WORKING_DIR}" -f "${COMPOSE_FILE}" "$@"
}

get_port() {
  local service="$1"
  local private_port="$2"
  local published

  published="$(compose port "${service}" "${private_port}")"
  echo "${published##*:}"
}

cleanup() {
  compose down
}
trap cleanup EXIT

print_header() {
  echo
  echo '------------------------------------------------'
  echo "$1"
  echo '------------------------------------------------'
  echo
}

# Run SQLite
print_header 'Run tests for SQLite'
composer run test

# Up databases
print_header 'Up databases'
compose up -d --wait --wait-timeout 120

# Run PostgreSQL versions
test_postgres() {
  local service="$1"
  local ver="$2"
  local port

  port="$(get_port "${service}" 5432)"

  print_header "Run tests for PostgreSQL ${ver} (port: ${port})"
  DATABASE_URL="pdo-pgsql://postgres:123@127.0.0.1:${port}/views-sync" composer run test
}

test_postgres postgres15 '15'
test_postgres postgres16 '16'
test_postgres postgres17 '17'
test_postgres postgres18 '18'
test_postgres postgres19 '19'

# Run MySQL versions
test_mysql() {
  local service="$1"
  local ver="$2"
  local port

  port="$(get_port "${service}" 3306)"

  print_header "Run tests for MySQL ${ver} (port: ${port})"
  DATABASE_URL="pdo-mysql://mysql:123@127.0.0.1:${port}/views-sync" composer run test
}

test_mysql mysql84 '8.4'
test_mysql mysql97 '9.7'
test_mysql mysql2610 '26.10'
