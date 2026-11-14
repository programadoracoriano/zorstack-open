#!/usr/bin/env bash
cd "$(dirname "${BASH_SOURCE[0]}")" || exit 1

CONTAINER="web"

# 2. Define ANSI Color Codes (so your echo outputs look beautiful)
BLUE='\033[0;34m'
GREEN='\033[0;32m'
NC='\033[0m'

CONTAINER="web"

if [ "$1" == "make" ]; then
    # 'shift' removes "make" ($1) so "$@" only contains the actual symfony commands
    shift

    # Check if a command was actually passed (e.g., "user" or "entity")
    if [ -z "$1" ]; then
        echo -e "${BLUE}Usage: bash make.sh make [maker-command]${NC} (e.g., bash make.sh make user)"
        exit 1
    fi

    # shellcheck disable=SC2145
    docker compose -f compose.dev.yaml exec -T "$CONTAINER" php bin/console make:"$@"
elif [ "$1" == "createsuperuser" ]; then
    # 'shift' removes "make" ($1) so "$@" only contains the actual symfony commands
    shift

    # Check if a command was actually passed (e.g., "user" or "entity")

    # shellcheck disable=SC2145
    docker compose -f compose.dev.yaml exec -T "$CONTAINER" php bin/console app:create-admin 
elif [ "$1" == "cleardb" ]; then
    # 'shift' removes "make" ($1) so "$@" only contains the actual symfony commands
    shift

    # Check if a command was actually passed (e.g., "user" or "entity")

    # shellcheck disable=SC2145
    docker compose -f compose.dev.yaml exec -T "$CONTAINER" php bin/console doctrine:database:drop --force

elif [ "$1" == "createdb" ]; then
    # 'shift' removes "make" ($1) so "$@" only contains the actual symfony commands
    shift
    
    docker compose -f compose.dev.yaml exec -T "$CONTAINER" php bin/console doctrine:database:create

elif [ "$1" == "migrate" ]; then
    # 'shift' removes "make" ($1) so "$@" only contains the actual symfony commands
    shift
    # Check if a command was actually passed (e.g., "user" or "entity")
    echo -e "${BLUE}Usage: bash make.sh make [maker-command]${NC} (e.g., bash make.sh make user)"
    # shellcheck disable=SC2145
    
    docker compose -f compose.dev.yaml exec -T "$CONTAINER" php bin/console doctrine:migrations:migrate
    
elif [ "$1" == "clear" ]; then
    # 'shift' removes "make" ($1) so "$@" only contains the actual symfony commands
    shift
    # Check if a command was actually passed (e.g., "user" or "entity")
    echo -e "${BLUE}Usage: bash make.sh clear [clear-cache]${NC} (e.g., bash make.sh clear)"
    # shellcheck disable=SC2145
    docker compose -f compose.dev.yaml exec -T "$CONTAINER" php bin/console cache:clear
    docker compose -f compose.dev.yaml exec -T "$CONTAINER" php bin/console cache:clear --env=test
elif [ "$1" == "test" ]; then
    set -e
    echo -e "${BLUE}=== Beginning verifications ===${NC}"
    # 1. Running PHPStan
    echo -e "\n${BLUE}>> Executing PHPStan (Level 9)...${NC}"
    docker compose -f compose.dev.yaml exec -T "$CONTAINER" vendor/bin/phpstan analyse --memory-limit=256M

    # 2. Validating Doctrine Schema (avoid blank breaks)
    echo -e "\n${BLUE}>> Validating Doctrine Mapping...${NC}"
    docker compose -f compose.dev.yaml exec -T "$CONTAINER" php bin/console doctrine:schema:validate --skip-sync

    # 3. Unit Tests
    echo -e "\n${BLUE}>> Executing unit tests...${NC}"
    docker compose -f compose.dev.yaml exec -T "$CONTAINER" vendor/bin/phpunit
    echo -e "\n${GREEN}=== All Done! Passed! ===${NC}"
elif [ "$1" == "phpunit" ]; then
    shift
    docker compose -f compose.dev.yaml exec -T "$CONTAINER" vendor/bin/phpunit "$@"
elif [ "$1" == "migratetestdb" ]; then
    shift
    docker compose -f compose.dev.yaml exec -T "$CONTAINER" php bin/console doctrine:migrations:migrate --env=test --no-interaction
fi
