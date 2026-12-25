#!/usr/bin/env bash

WORKING_DIR="$(dirname "$(dirname "$(realpath "$0")")")"
cd "${WORKING_DIR}" || exit $?

for doctrine_dbal_ver in '3.6.*' '^3.0' '4.0.*' '^4.0 <4.3' '^4.0'; do
  for doctrine_persistence in '3.1.*' '^3.1' '^4.0'; do
    for doctrine_sql_formatter in '1.1.*' '^1.0'; do
      for symfony_console_version in '^6.4' '^7.4' '8.0.*' '8.1.*' '^8.0'; do
        composer install &&
        composer update \
          --with "doctrine/dbal:${doctrine_dbal_ver}" \
          --with "doctrine/persistence:${doctrine_persistence}" \
          --with "doctrine/sql-formatter:${doctrine_sql_formatter}" \
          --with "symfony/console:${symfony_console_version}" \
          --with-all-dependencies &&
        composer run checks || exit $?
      done
    done
  done
done