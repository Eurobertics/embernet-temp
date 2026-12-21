#!/bin/bash
set -e

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
source "$ROOT_DIR/.env.dev"

echo ">>> Creating embernet-dev network..."
docker network create embernet-dev 2>/dev/null || true

for SERVICE_DIR in "$ROOT_DIR"/apps/embernet-*/; do
    SERVICE=$(basename "$SERVICE_DIR")
    IMAGE_NAME="${SERVICE#embernet-}"  # ergibt "ai" aus "embernet-ai"

    if [ ! -f "$SERVICE_DIR/Dockerfile.dev" ]; then
        echo ">>> Skipping $SERVICE (no Dockerfile.dev found)"
        continue
    fi

    echo ">>> Building $SERVICE..."
    docker build \
        --build-arg USERNAME=$USERNAME \
        -f "$SERVICE_DIR/Dockerfile.dev" \
        -t "embernet/$IMAGE_NAME:dev" \
        "$SERVICE_DIR"
    echo ">>> $SERVICE done."
done

echo "All dev images built successfully."
