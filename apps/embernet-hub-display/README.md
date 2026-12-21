# EmberNet Hub Display

Native C++ display service for the EmberNet hub. The initial development
backend uses LVGL 9.5 with SDL2 and opens an 800 x 480 preview window. Direct
DRM/KMS output and evdev touch input will be added as separate platform
backends. CPR provides the HTTP transport for the EmberNet REST APIs.

## Architecture

The application keeps domain data, UI composition, and hardware access
separate:

```text
EmberNet REST APIs
        |
        v
application state snapshots
        |
        v
LVGL widgets, layout, charts, and events
        |
        +-- development: SDL window and mouse
        |
        `-- Raspberry Pi: DRM/KMS or fbdev and evdev touch
```

LVGL renders the UI into pixel buffers. In the development backend, LVGL's SDL
driver uploads the completed buffer into a persistent SDL texture and presents
it in a desktop window. On the target device, a Linux display driver will hand
the rendered buffer to DRM/KMS or `/dev/fb0` instead. UI code must not depend on
the selected display backend.

The initial target is an 800 x 480 DSI display attached to a Raspberry Pi 5. Its
touch controller is exposed through Linux evdev as a generic FT5x06 device.

## Local build

Requirements:

- CMake 3.25 or newer
- C and C++ compilers
- Git
- SDL2 development files
- libcurl development files

```bash
cmake --preset local
cmake --build --preset local
./build/local/embernet-hub-display
```

The first configure downloads the pinned LVGL `v9.5.0` source.

## Development container

Build the reusable development image:

```bash
docker build \
  --build-arg USER_UID="$(id -u)" \
  --build-arg USER_GID="$(id -g)" \
  --tag embernet/hub-display:dev \
  --file Dockerfile.dev \
  .
```

Configure and compile the mounted source directory:

```bash
docker run --rm \
  --volume "$PWD:/workspace" \
  embernet/hub-display:dev \
  cmake --preset docker

docker run --rm \
  --volume "$PWD:/workspace" \
  embernet/hub-display:dev \
  cmake --build --preset docker
```

Displaying the SDL preview from a container requires forwarding the local
display socket. The exact parameters depend on whether the host uses WSLg,
X11, or Wayland. Building does not require display access.

For the current WSLg/X11 environment:

```bash
docker run --rm \
  --volume "$PWD:/workspace" \
  --volume /tmp/.X11-unix:/tmp/.X11-unix:rw \
  --env DISPLAY \
  embernet/hub-display:dev \
  ./build/docker/embernet-hub-display
```

## Raspberry Pi release test

The release preset excludes SDL completely and enables LVGL's Linux framebuffer
and evdev drivers. Build the temporary ARM64 test image directly on the
Raspberry Pi:

```bash
docker build \
  --build-arg USER_UID="$(id -u)" \
  --build-arg USER_GID="$(id -g)" \
  --tag embernet/hub-display:release-build \
  --file Dockerfile.release \
  .

docker run --rm --volume "$PWD:/workspace" \
  embernet/hub-display:release-build cmake --preset release-docker

docker run --rm --volume "$PWD:/workspace" \
  embernet/hub-display:release-build cmake --build --preset release-docker
```

Test framebuffer output first without touch:

```bash
docker run --rm --interactive --tty \
  --volume "$PWD:/workspace" \
  --device /dev/fb0:/dev/fb0 \
  --group-add "$(getent group video | cut -d: -f3)" \
  --env-file .env.local \
  --env EMBERNET_INPUT_DEVICE= \
  embernet/hub-display:release-build \
  ./build/release-docker/embernet-hub-display
```

Then add touch through a stable host path:

```bash
docker run --rm --interactive --tty \
  --volume "$PWD:/workspace" \
  --device /dev/fb0:/dev/fb0 \
  --device /dev/input/by-path/platform-1f00088000.i2c-event:/dev/input/touchscreen \
  --group-add "$(getent group video | cut -d: -f3)" \
  --group-add "$(getent group input | cut -d: -f3)" \
  --env-file .env.local \
  embernet/hub-display:release-build \
  ./build/release-docker/embernet-hub-display
```

## Runtime configuration

The preview reads live dashboard data from EmberNet Core. All settings are
provided at runtime; never bake the production token into an image:

```env
EMBERNET_CORE_API_URL=http://embernet-core.localdomain:8080
EMBERNET_API_TOKEN=<internal-service-token>
EMBERNET_SENSOR_IDENTIFIER=miner-temp-1
```

The application fetches data immediately on startup and then every 120 seconds.
Home displays the latest 400 raw temperature readings. Details displays the two
latest AI analyses.

## Raspberry Pi production service

Build the self-contained runtime image:

```bash
docker build \
  --build-arg USER_UID="$(id -u)" \
  --build-arg USER_GID="$(id -g)" \
  --tag ghcr.io/eurobertics/embernet-hub-display:latest \
  --file Dockerfile.prod \
  .
```

The complete reproducible host setup is in
[`deploy/README.md`](deploy/README.md). It covers hardware discovery, the
`embernet-hub-display.env.dist` template, Getty/fbcon configuration, automatic
systemd startup, GitHub Actions rollout, rollback and cleanup.

Example preview run:

```bash
docker run --rm \
  --volume "$PWD:/workspace" \
  --volume /tmp/.X11-unix:/tmp/.X11-unix:rw \
  --env DISPLAY \
  --env-file /path/to/embernet-hub-display.env \
  embernet/hub-display:dev \
  ./build/docker/embernet-hub-display
```

## Current scope

- C++20 application shell
- LVGL pinned to `v9.5.0`
- CPR pinned to `1.14.2`
- SDL2 display and mouse input
- SDL-free Linux framebuffer and evdev release backend
- 800 x 480 EmberNet dashboard preview
- live temperature chart and AI analysis detail view
- synchronous GET/POST client with default and per-request headers

The HTTP client is intentionally synchronous and is called by the dashboard
worker. Completed snapshots are published to the LVGL thread without blocking
its event loop.

Example with EmberNet's bearer-token header:

```cpp
embernet::http::HttpClient core{
    "http://embernet-core.localdomain:8080",
    {
        {"Accept", "application/json"},
        {"Authorization", "Bearer " + apiToken},
    }
};

const auto response = core.get("/health");
if (response.isSuccessful()) {
    // Parse response.body and publish a new UI snapshot.
}
```

## Planned next steps

1. Build and publish the production image through GitHub Actions.
2. Pull the published GHCR image on the Hub Pi.
