#!/usr/bin/env bash
# =============================================================================
# LaravelPDF - Development Helper Script
# =============================================================================
#
# Usage:
#   ./dev.sh build       Build the Docker image
#   ./dev.sh up          Start the container in background
#   ./dev.sh down        Stop the container
#   ./dev.sh shell       Open a shell inside the container
#   ./dev.sh test        Run all tests
#   ./dev.sh test:unit   Run unit tests only
#   ./dev.sh test:feat   Run feature tests only
#   ./dev.sh test:load   Run load/stress tests
#   ./dev.sh lint        Run PHPStan static analysis
#   ./dev.sh composer    Run composer command (e.g., ./dev.sh composer require foo/bar)
#   ./dev.sh php         Run PHP command (e.g., ./dev.sh php -v)
#   ./dev.sh example     Run an example (e.g., ./dev.sh example 01_basic)
#   ./dev.sh certs       Regenerate test certificates
#   ./dev.sh clean       Remove containers, images and volumes
#
# =============================================================================

set -euo pipefail

COMPOSE="docker compose"
SERVICE="app"
CONTAINER="laravelpdf-dev"

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

info() { echo -e "${BLUE}[INFO]${NC} $*"; }
ok()   { echo -e "${GREEN}[OK]${NC} $*"; }
warn() { echo -e "${YELLOW}[WARN]${NC} $*"; }
err()  { echo -e "${RED}[ERROR]${NC} $*"; }

# Check if Docker is running
check_docker() {
    if ! docker info &>/dev/null; then
        err "Docker is not running. Please start Docker Desktop."
        exit 1
    fi
}

# Check if container is running
is_running() {
    docker ps --format '{{.Names}}' | grep -q "^${CONTAINER}$"
}

ensure_running() {
    if ! is_running; then
        warn "Container not running. Starting..."
        cmd_up
    fi
}

# --- Commands ----------------------------------------------------------------

cmd_build() {
    info "Building Docker image..."
    $COMPOSE build --no-cache
    ok "Image built successfully!"
}

cmd_up() {
    info "Starting container..."
    $COMPOSE up -d
    ok "Container running! Use './dev.sh shell' to enter."
}

cmd_down() {
    info "Stopping container..."
    $COMPOSE down
    ok "Container stopped."
}

cmd_shell() {
    ensure_running
    info "Opening shell..."
    docker exec -it $CONTAINER bash
}

cmd_test() {
    ensure_running
    info "Running all tests..."
    docker exec -t $CONTAINER vendor/bin/phpunit --colors=always "$@"
}

cmd_test_unit() {
    ensure_running
    info "Running unit tests..."
    docker exec -t $CONTAINER vendor/bin/phpunit --colors=always --testsuite=Unit "$@"
}

cmd_test_feature() {
    ensure_running
    info "Running feature tests..."
    docker exec -t $CONTAINER vendor/bin/phpunit --colors=always --testsuite=Feature "$@"
}

cmd_test_load() {
    ensure_running
    info "Running load tests..."
    docker exec -t $CONTAINER php -d memory_limit=512M vendor/bin/phpunit --colors=always --testsuite=Load "$@"
}

cmd_lint() {
    ensure_running
    info "Running PHPStan..."
    docker exec -t $CONTAINER vendor/bin/phpstan analyse src --level=6 "$@"
}

cmd_composer() {
    ensure_running
    info "Running: composer $*"
    docker exec -t $CONTAINER composer "$@"
}

cmd_php() {
    ensure_running
    docker exec -t $CONTAINER php "$@"
}

cmd_example() {
    ensure_running
    local example="$1"
    shift

    # Add .php extension if not present
    [[ "$example" != *.php ]] && example="${example}.php"

    if [[ ! -f "examples/$example" ]]; then
        err "Example not found: examples/$example"
        echo ""
        echo "Available examples:"
        ls -1 examples/*.php 2>/dev/null | sed 's|examples/||'
        exit 1
    fi

    info "Running example: $example"
    docker exec -t $CONTAINER php "examples/$example" "$@"
    ok "Output saved to ./output/ directory"
}

cmd_certs() {
    ensure_running
    info "Regenerating test certificates..."
    docker exec -t $CONTAINER bash -c '
        mkdir -p /app/tests/certs

        # Root CA
        openssl req -x509 -newkey rsa:2048 -nodes \
            -keyout /app/tests/certs/ca.key \
            -out /app/tests/certs/ca.crt \
            -days 3650 \
            -subj "/C=BR/ST=SP/L=SaoPaulo/O=LaravelPDF Test CA/CN=LaravelPDF Root CA"

        # Signer 1
        openssl req -newkey rsa:2048 -nodes \
            -keyout /app/tests/certs/signer1.key \
            -out /app/tests/certs/signer1.csr \
            -subj "/C=BR/ST=SP/L=SaoPaulo/O=LaravelPDF/CN=Signer One"
        openssl x509 -req -in /app/tests/certs/signer1.csr \
            -CA /app/tests/certs/ca.crt -CAkey /app/tests/certs/ca.key \
            -CAcreateserial -out /app/tests/certs/signer1.crt -days 3650 -sha256
        openssl pkcs12 -export -legacy \
            -out /app/tests/certs/signer1.pfx \
            -inkey /app/tests/certs/signer1.key \
            -in /app/tests/certs/signer1.crt \
            -certfile /app/tests/certs/ca.crt \
            -passout pass:test1234
        cat /app/tests/certs/signer1.crt /app/tests/certs/signer1.key > /app/tests/certs/signer1.pem

        # Signer 2
        openssl req -newkey rsa:2048 -nodes \
            -keyout /app/tests/certs/signer2.key \
            -out /app/tests/certs/signer2.csr \
            -subj "/C=BR/ST=RJ/L=RioDeJaneiro/O=LaravelPDF/CN=Signer Two"
        openssl x509 -req -in /app/tests/certs/signer2.csr \
            -CA /app/tests/certs/ca.crt -CAkey /app/tests/certs/ca.key \
            -CAcreateserial -out /app/tests/certs/signer2.crt -days 3650 -sha256
        openssl pkcs12 -export -legacy \
            -out /app/tests/certs/signer2.pfx \
            -inkey /app/tests/certs/signer2.key \
            -in /app/tests/certs/signer2.crt \
            -certfile /app/tests/certs/ca.crt \
            -passout pass:test5678
        cat /app/tests/certs/signer2.crt /app/tests/certs/signer2.key > /app/tests/certs/signer2.pem

        rm -f /app/tests/certs/*.csr /app/tests/certs/*.srl
    '
    ok "Certificates regenerated!"
}

cmd_clean() {
    warn "This will remove all containers, images and volumes."
    read -p "Continue? [y/N] " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        $COMPOSE down -v --rmi all
        ok "Cleaned up!"
    fi
}

cmd_help() {
    echo ""
    echo -e "${BLUE}╔══════════════════════════════════════════════════════════╗${NC}"
    echo -e "${BLUE}║            LaravelPDF - Development Helper              ║${NC}"
    echo -e "${BLUE}╚══════════════════════════════════════════════════════════╝${NC}"
    echo ""
    echo "Usage: ./dev.sh <command> [arguments]"
    echo ""
    echo "Commands:"
    echo -e "  ${GREEN}build${NC}         Build the Docker image"
    echo -e "  ${GREEN}up${NC}            Start the container in background"
    echo -e "  ${GREEN}down${NC}          Stop the container"
    echo -e "  ${GREEN}shell${NC}         Open a bash shell inside the container"
    echo -e "  ${GREEN}test${NC}          Run all tests"
    echo -e "  ${GREEN}test:unit${NC}     Run unit tests only"
    echo -e "  ${GREEN}test:feat${NC}     Run feature tests only"
    echo -e "  ${GREEN}test:load${NC}     Run load/stress tests"
    echo -e "  ${GREEN}lint${NC}          Run PHPStan static analysis"
    echo -e "  ${GREEN}composer${NC}      Run a composer command"
    echo -e "  ${GREEN}php${NC}           Run a PHP command"
    echo -e "  ${GREEN}example${NC}       Run an example file"
    echo -e "  ${GREEN}certs${NC}         Regenerate test certificates"
    echo -e "  ${GREEN}clean${NC}         Remove containers, images and volumes"
    echo ""
    echo "Examples:"
    echo "  ./dev.sh build                    # Build Docker image"
    echo "  ./dev.sh test                     # Run all tests"
    echo "  ./dev.sh example 03_dual_signatures  # Run dual signature example"
    echo "  ./dev.sh php -v                   # Check PHP version"
    echo "  ./dev.sh composer require foo/bar # Install package"
    echo ""
}

# --- Main --------------------------------------------------------------------

check_docker

case "${1:-help}" in
    build)       cmd_build ;;
    up)          cmd_up ;;
    down)        cmd_down ;;
    shell)       cmd_shell ;;
    test)        shift; cmd_test "$@" ;;
    test:unit)   shift; cmd_test_unit "$@" ;;
    test:feat)   shift; cmd_test_feature "$@" ;;
    test:load)   shift; cmd_test_load "$@" ;;
    lint)        shift; cmd_lint "$@" ;;
    composer)    shift; cmd_composer "$@" ;;
    php)         shift; cmd_php "$@" ;;
    example)     shift; cmd_example "$@" ;;
    certs)       cmd_certs ;;
    clean)       cmd_clean ;;
    help|--help|-h) cmd_help ;;
    *)
        err "Unknown command: $1"
        cmd_help
        exit 1
        ;;
esac
