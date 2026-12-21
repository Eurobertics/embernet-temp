# EmberNet Hub Display: Agent Notes

These instructions apply to `apps/embernet-hub-display`.

## Purpose

This service is a native C++ display application for the Raspberry Pi running
the EmberNet Hub. It must work without X11, Wayland, a window manager, or a
session manager on the target device. It will ultimately run in a Docker
container with only the required display and input devices exposed.

## Target hardware

- Raspberry Pi 5 Model B, ARM64
- Debian 13 (Trixie)
- 800 x 480 DSI display
- DRM connector currently exposed as `card0-DSI-1`
- Compatibility framebuffer currently exposed as `/dev/fb0`
- FT5x06 touch controller exposed through evdev

Do not permanently rely on numeric device names such as `card1` or `event3`.
Prefer discovery or stable `/dev/*/by-path` links, with explicit environment
variables available as deployment overrides.

## Architecture decisions

- Use C++20 for application and domain code.
- Use LVGL 9.5 for widgets, layout, charts, styles, and UI events.
- Use LVGL's SDL2 backend for the local 800 x 480 development preview.
- Add direct DRM/KMS or fbdev and evdev backends for the Raspberry Pi.
- Keep all UI code independent of the active display and input backend.
- Use CPR 1.14.2 as the C++ HTTP layer, linked against system libcurl.
- Keep dependency versions pinned for reproducible container and CI builds.
- Do not make blocking HTTP calls from the LVGL thread. Fetch data in a worker
  and publish completed immutable snapshots to the UI.
- Do not use a privileged runtime container. Expose only the required devices,
  groups, udev data, and sysfs paths.

## Development commands

Run commands from this service directory.

Build the development image:

```bash
docker build \
  --build-arg USER_UID="$(id -u)" \
  --build-arg USER_GID="$(id -g)" \
  --tag embernet/hub-display:dev \
  --file Dockerfile.dev \
  .
```

Configure and compile:

```bash
docker run --rm --volume "$PWD:/workspace" \
  embernet/hub-display:dev cmake --preset docker

docker run --rm --volume "$PWD:/workspace" \
  embernet/hub-display:dev cmake --build --preset docker
```

Run the preview in the current WSLg/X11 environment:

```bash
docker run --rm \
  --volume "$PWD:/workspace" \
  --volume /tmp/.X11-unix:/tmp/.X11-unix:rw \
  --env DISPLAY \
  embernet/hub-display:dev \
  ./build/docker/embernet-hub-display
```

Build the SDL-free Linux framebuffer release:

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

## Current state

- SDL display and mouse backend works.
- Linux framebuffer and optional evdev backend compile without SDL.
- The dashboard renders at 800 x 480.
- Home renders the latest 400 raw temperature readings from EmberNet Core.
- Details renders the two latest AI analysis results.
- API polling runs in a worker immediately at startup and every 120 seconds.
- The CPR-based synchronous GET/POST wrapper supports default and per-request
  headers, response headers, timeouts, and transport error reporting.
- DRM/KMS, production packaging, and C++ CI are not implemented yet.
