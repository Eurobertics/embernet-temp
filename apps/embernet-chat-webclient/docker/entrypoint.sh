#!/bin/sh
set -e

# Warte kurz damit Volume-Mounts fertig sind
sleep 1

# Production Config: .env.prod wird zur Basis
#RUN cp .env.prod .env.local

# Generiere APP_SECRET und füge es zu .env.local hinzu
#RUN echo "APP_SECRET=$(head -c 32 /dev/urandom | base64 | tr -d '/+=' | head -c 32)" >> .env.local

# Symfony: Cache optimized env
composer dump-env prod

# Cache vorab warmlaufen lassen (erstellt alle nötigen Files)
php bin/console cache:warmup --env=prod

chown -R www-data:www-data ./var

# Führe den eigentlichen Container-Befehl aus (wenn vorhanden)
exec "$@"
