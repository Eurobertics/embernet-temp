#!/bin/bash
set -e

# Globale Dev-Config laden (relativ zum Skript, nicht zum CWD)
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
source "$SCRIPT_DIR/../../../.env.dev"

IMAGE="embernet/chat-webclient:dev"
CONTAINER_NAME="embernet-chat-webclient"
WORKDIR="/$CONTAINER_NAME"

# Container bereits am laufen?
if docker ps -q -f name="$CONTAINER_NAME" | grep -q .; then
    echo ">>> Container läuft bereits, steige ein..."
    docker exec -it "$CONTAINER_NAME" bash
    exit 0
fi

# Container starten
docker run -d --user $USERNAME --rm --name $CONTAINER_NAME --network embernet-dev \
  -p 5173:5173 \
  -p 8080:80 \
  -v "$(pwd):$WORKDIR" \
  -w "$WORKDIR" \
  "$IMAGE" \
  bash -c "
    sleep infinity
  "

echo ">>> Container gestartet, steige ein mit:"
echo "# docker exec -it $CONTAINER_NAME bash"
echo ""
