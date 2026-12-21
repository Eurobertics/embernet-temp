# EmberNet Hub Display deployment

These files configure a Raspberry Pi as an appliance-style EmberNet display.
The application image remains portable: framebuffer, touch device and host
group IDs are supplied by the host configuration.

## 1. Discover the hardware

Verify the framebuffer, connected DRM connector and touch device:

```bash
for fb in /sys/class/graphics/fb[0-9]*; do
  printf '%s: ' "$fb"
  cat "$fb/name"
done

for status in /sys/class/drm/card*-DSI-*/status; do
  printf '%s: ' "$status"
  cat "$status"
done

for event in /sys/class/input/event*; do
  printf '%s: ' "$(basename "$event")"
  cat "$event/device/name"
done

ls -l /dev/input/by-path/
getent group video
getent group input
```

Use a stable `/dev/input/by-path/...` link. Numeric names such as `event3` can
change after a reboot or hardware change.

## 2. Install the host configuration

```bash
sudo install -d -m 0755 /etc/embernet
sudo install -m 0600 \
  deploy/embernet-hub-display.env.dist \
  /etc/embernet/embernet-hub-display.env
sudoedit /etc/embernet/embernet-hub-display.env
```

Set the API token, discovered device paths and numeric `video`/`input` group
IDs. The file is both the systemd host configuration and the Docker environment
file. Values beginning with `EMBERNET_HOST_` are ignored by the application.

Log in to GHCR with a read-only package token and pull the selected image:

```bash
cat /path/to/gh_deploy_token.txt \
  | docker login ghcr.io -u eurobertics --password-stdin
docker pull ghcr.io/eurobertics/embernet-hub-display:latest
```

## 3. Install automatic startup

```bash
sudo install -m 0644 \
  deploy/embernet-display-console.service \
  /etc/systemd/system/
sudo install -m 0644 \
  deploy/embernet-hub-display.service \
  /etc/systemd/system/

sudo systemctl mask getty@tty1.service
sudo systemctl daemon-reload
sudo systemctl enable embernet-display-console.service
sudo systemctl enable embernet-hub-display.service
sudo systemctl start embernet-display-console.service
sudo systemctl start embernet-hub-display.service
```

The console unit detaches every Linux virtual console backed by a framebuffer.
Masking `getty@tty1` prevents a login prompt from competing with LVGL. This does
not disable SSH or serial administration.

## 4. Verify startup and hardware access

```bash
systemctl is-active embernet-display-console.service
systemctl is-active embernet-hub-display.service
systemctl is-enabled getty@tty1.service

for bind in /sys/class/vtconsole/vtcon*/bind; do
  printf '%s=' "$bind"
  cat "$bind"
done

docker ps --filter name=embernet-hub-display
journalctl -u embernet-hub-display.service -b --no-pager
```

Reboot once and repeat these checks. The framebuffer console must remain
detached, the display service must be active, and both Home and Details must
respond to touch.

## 5. GitHub Actions release test

1. Commit and push all Hub Display production files.
2. Run the `Build Service Image` workflow with service
   `embernet-hub-display`.
3. Note the commit SHA used by the successful workflow.
4. On the Pi, pull the immutable image first:

   ```bash
   docker pull ghcr.io/eurobertics/embernet-hub-display:<commit-sha>
   ```

5. Set `EMBERNET_IMAGE` in `/etc/embernet/embernet-hub-display.env` to that
   SHA tag and restart:

   ```bash
   sudo systemctl restart embernet-hub-display.service
   ```

6. Verify the image ID, logs, API data, chart and touch navigation:

   ```bash
   docker inspect embernet-hub-display \
     --format '{{.Config.Image}} {{.Image}} {{.State.Status}}'
   journalctl -u embernet-hub-display.service -b --no-pager -n 100
   ```

7. After acceptance, either retain the immutable SHA tag or switch
   `EMBERNET_IMAGE` to `:latest`, pull it, and restart the service.

## Update and rollback

Always pull before restarting because systemd deliberately does not perform
network mutations during boot:

```bash
docker pull ghcr.io/eurobertics/embernet-hub-display:<tag>
sudo systemctl restart embernet-hub-display.service
```

Rollback is the same operation with the last known-good commit SHA tag.

## Cleanup after the GHCR test

Only after the published image has passed a reboot and touch test:

```bash
sudo systemctl stop embernet-hub-display.service
docker image inspect ghcr.io/eurobertics/embernet-hub-display:<commit-sha>
sudo systemctl start embernet-hub-display.service
```

Confirm the service no longer contains a repository bind mount:

```bash
docker inspect embernet-hub-display --format '{{json .Mounts}}'
```

The temporary source checkout under
`/home/eurobertics/embernet-build/embernet-hub-display` can then be removed.
Keep `/etc/embernet/embernet-hub-display.env`, the installed systemd units and
Docker's GHCR image.

## Adapting another display

The LVGL fbdev backend reads resolution and color depth from the configured
framebuffer. For another screen, update the two host device paths and group IDs
in `/etc/embernet/embernet-hub-display.env`. Confirm that the framebuffer uses
16, 24 or 32 bits per pixel and calibrate or rotate evdev input if the physical
orientation differs. A DRM/KMS-only display without a compatibility framebuffer
requires a separate backend.
