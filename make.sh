#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"

readonly COMPOSE_FILE="compose.dev.yaml"
readonly CONTAINER="web"

readonly BLUE='\033[0;34m'
readonly GREEN='\033[0;32m'
readonly RED='\033[0;31m'
readonly NC='\033[0m'

info() { echo -e "${BLUE}$*${NC}"; }
success() { echo -e "${GREEN}$*${NC}"; }
error() { echo -e "${RED}$*${NC}" >&2; }

# Run a command inside the app container.
run() {
    docker compose -f "$COMPOSE_FILE" exec -T "$CONTAINER" "$@"
}

# Run a Symfony console command inside the app container.
console() {
    run php bin/console "$@"
}

usage() {
    cat <<EOF
Usage: bash make.sh <command> [arguments]

Commands:
  make <maker>      Run a maker command (e.g., make entity -> make:entity)
  createsuperuser   Create an admin user
  createdb          Create the database
  cleardb           Drop the database
  migrate           Run database migrations
  migratetestdb     Run database migrations in the test environment
  clear             Clear the cache (dev and test)
  permissions       Make var/ and public/images writable by the PHP user
  phpunit [args]    Run PHPUnit, forwarding any arguments
  twiglint [paths]  Check Twig templates with djlint and twig-cs-fixer
  format [paths]    Format Twig templates with djlint, then twig-cs-fixer
  test              Run PHPStan, Doctrine schema validation, Twig lint and PHPUnit
  help              Show this help
EOF
}

cmd_make() {
    if [ $# -eq 0 ]; then
        error "Missing maker command."
        info "Usage: bash make.sh make <maker> (e.g., bash make.sh make user)"
        exit 1
    fi
    local maker="$1"
    shift
    console "make:${maker}" "$@"
}

cmd_createsuperuser() { console app:create-admin; }
cmd_createdb() { console doctrine:database:create; }
cmd_cleardb() { console doctrine:database:drop --force; }
cmd_migrate() { console doctrine:migrations:migrate; }
cmd_migratetestdb() { console doctrine:migrations:migrate --env=test --no-interaction; }
cmd_phpunit() {
    info "\n>> Clearing test cache..."
    console cache:clear --env=test
    info "\n>> Running PHPUnit..."
    run vendor/bin/phpunit "$@"; 
}

cmd_twiglint() {
    local paths=("${@:-templates}")
    run djlint --check "${paths[@]}"
    run vendor/bin/twig-cs-fixer lint "${paths[@]}"
}

# djlint runs first: twig-cs-fixer is configured to agree with its output.
cmd_format() {
    local paths=("${@:-templates}")
    run vendor/bin/php-cs-fixer fix
    run djlint --reformat --quiet "${paths[@]}"
    run vendor/bin/twig-cs-fixer lint --fix "${paths[@]}"
}

# php-fpm runs as www-data (uid 82), which doesn't match the host user that owns the bind mount.
cmd_permissions() {
    run mkdir -p public/images public/media
    run chmod -R a+rwX var public/images public/media
}

cmd_clear() {
    console cache:clear
    console cache:clear --env=test
}

cmd_test() {
    
    info "=== Beginning verifications ==="
    info "\n>> Clearing Cache..."
    cmd_clear
    info "\n>> Executing PHPStan (Level 9)..."
    run vendor/bin/phpstan analyse --memory-limit=256M

    info "\n>> Validating Doctrine Mapping..."
    console doctrine:schema:validate --skip-sync

    info "\n>> Linting Twig templates..."
    cmd_twiglint

    info "\n>> Executing unit tests..."
    run vendor/bin/phpunit

    success "\n=== All Done! Passed! ==="
}

main() {
    local command="${1:-help}"
    [ $# -gt 0 ] && shift

    case "$command" in
        make | createsuperuser | createdb | cleardb | migrate | migratetestdb | clear | permissions | phpunit | twiglint | format | test)
            "cmd_${command}" "$@"
            ;;
        help | -h | --help)
            usage
            ;;
        *)
            error "Unknown command: ${command}"
            usage >&2
            exit 1
            ;;
    esac
}

main "$@"
