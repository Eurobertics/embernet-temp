# EmberNet

EmberNet is a distributed, AI-powered system designed to sense, transport and
understand the physical world. The initial production environment runs inside a
private home LAN on Raspberry Pis.

The complete host and port assignment is documented in
[`docs/DEPLOYMENT_TOPOLOGY.md`](docs/DEPLOYMENT_TOPOLOGY.md).

## Production conventions

- Run Docker as host user `eurobertics`, without `sudo`.
- Store deployments below `/home/eurobertics/embernet/<service>/`.
- Store service environments in `secrets/.env.local` with mode `0600`.
- Use the same `EMBERNET_API_TOKEN` for internal service-to-service requests.
- Do not append `/` to service base URLs in production Env files.
- Images are private and must be pulled after logging in to GHCR with a
  read-only package token.
- Containers use `--restart unless-stopped`.

Example registry login:

```bash
cat gh_deploy_token.txt | docker login ghcr.io -u eurobertics --password-stdin
```

Create an Env file from the corresponding `.env.local.dist` file in the
application directory. Replace every placeholder and never commit the resulting
production file.

## Sensor Pi

Host: `cisternreceiver.localdomain`

```bash
mkdir -p /home/eurobertics/embernet/embernet-water-level-sensor/{secrets,data}
chmod 700 /home/eurobertics/embernet/embernet-water-level-sensor/secrets
chmod 600 /home/eurobertics/embernet/embernet-water-level-sensor/secrets/.env.local

docker run -d \
  --name embernet-water-level-sensor \
  --restart unless-stopped \
  -p 8080:80 \
  --env-file /home/eurobertics/embernet/embernet-water-level-sensor/secrets/.env.local \
  -v /sys/bus/w1/devices/28-0485b30a6461:/sys/bus/w1/devices/28-0485b30a6461:ro \
  -v /home/eurobertics/embernet/embernet-water-level-sensor/data:/app/var/data:rw \
  ghcr.io/eurobertics/embernet-water-level-sensor:latest
```

## Core and Auth Pi

Host: `embernet-core.localdomain`

Copy the production Compose files as follows:

```text
apps/embernet-core-api/docker-compose.prod.yaml
  -> /home/eurobertics/embernet/embernet-core-api/compose.yaml

apps/embernet-auth/docker-compose.prod.yaml
  -> /home/eurobertics/embernet/embernet-auth/compose.yaml
```

Core starts on port `8080`:

```bash
cd /home/eurobertics/embernet/embernet-core-api
docker compose pull
docker compose up -d
docker compose ps
```

Auth starts on port `8081`. Its encrypted JWT keys must exist before startup at
`secrets/jwt/private.pem` and `secrets/jwt/public.pem`; the configured
`JWT_PASSPHRASE` must match the private key.

```bash
cd /home/eurobertics/embernet/embernet-auth
docker compose pull
docker compose up -d
docker compose ps
curl --fail http://localhost:8081/health
```

Register the current temperature sensor in Core from the Core API container:

```bash
docker compose exec core_api php bin/console embernet:sensors:upsert \
  MinerRoomTempSensor \
  miner-temp-1 \
  http://cisternreceiver.localdomain:8080/api/v1/tempdata \
  '<EMBERNET_API_TOKEN>' \
  600 \
  http://cisternreceiver.localdomain:8080/api/v1/confirm \
  Temperature \
  1800
```

## AI and Hub Pi

Host: `embernet-hub.localdomain`

AI and Hub share a private Docker network. Ollama remains unavailable from the
LAN and stores its model in the persistent `ollama_models` volume.

```bash
docker network create embernet-ai 2>/dev/null || true
docker volume create ollama_models

docker run -d \
  --name embernet-ai \
  --restart unless-stopped \
  --network embernet-ai \
  --env-file /home/eurobertics/embernet/embernet-ai/secrets/.env.local \
  -v ollama_models:/root/.ollama \
  ghcr.io/eurobertics/embernet-ai:latest
```

The initial AI start downloads `llama3.2:3b` and can take several minutes. A
successful model installation can be checked with:

```bash
docker exec embernet-ai ollama list
docker logs --tail 100 embernet-ai
```

The Hub needs valid `OPENAI_API_KEY` and `BRAVE_SEARCH_API_KEY` values. It is
published on port `8080`:

```bash
docker run -d \
  --name embernet-hub \
  --restart unless-stopped \
  --network embernet-ai \
  -p 8080:80 \
  --env-file /home/eurobertics/embernet/embernet-hub/secrets/.env.local \
  ghcr.io/eurobertics/embernet-hub:latest
```

#### Note:
For details about the display at the hub PI, please see
`apps/embernet-hub-display/README.md`. The reproducible Raspberry Pi host setup,
systemd startup, GHCR release test and rollback procedure are documented in
`apps/embernet-hub-display/deploy/README.md`.

## Basic verification

```bash
docker ps
curl --fail http://embernet-core.localdomain:8080/health
curl --fail http://embernet-core.localdomain:8081/health
test "$(curl --silent --output /dev/null --write-out '%{http_code}' \
  http://cisternreceiver.localdomain:8080/api/v1/tempdata)" = "401"
test "$(curl --silent --output /dev/null --write-out '%{http_code}' \
  -X POST http://embernet-hub.localdomain:8080/api/v1/chat)" = "401"
```

Protected endpoints should return HTTP `401` without the internal bearer token.
For AI, verify that `ollama`, `supervisord` and the Symfony scheduler remain
running. For Hub, verify that Nginx, PHP-FPM and the proactive scheduler remain
running.

All project console commands use the `embernet:*` prefix. Run them inside the
corresponding application container.

## Updating and rollback

Pulling `latest` supports the normal rolling update workflow. Every build also
publishes the Git commit SHA as an immutable image tag for rollback.

```bash
docker pull ghcr.io/eurobertics/<service>:latest
docker stop <service>
docker rm <service>
# Run the service again with the same Env file, mounts, network and ports.
```

Do not remove named database or Ollama volumes during a normal update.
