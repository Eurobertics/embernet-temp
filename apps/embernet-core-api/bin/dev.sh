#!/bin/bash
set -e

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
source "$SCRIPT_DIR/../../../.env.dev"

CONTAINER_NAME="embernet-core-api"

# Container bereits am laufen?
if docker ps -q -f name="$CONTAINER_NAME" | grep -q .; then
    echo ">>> Container läuft bereits, steige ein..."
    docker exec -it "$CONTAINER_NAME" bash
    exit 0
fi

# Stack starten
docker compose --env-file "$SCRIPT_DIR/../../../.env.dev" -f "$SCRIPT_DIR/../docker-compose.dev.yaml" up -d

echo ">>> Stack gestartet."
echo "# docker exec -it $CONTAINER_NAME bash"

