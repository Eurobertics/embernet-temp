#!/bin/sh
set -e

# Production Config: .env.prod wird zur Basis
#cp .env.prod .env.local

# Generiere APP_SECRET und füge es zu .env.local hinzu
#echo "APP_SECRET=$(head -c 32 /dev/urandom | base64 | tr -d '/+=' | head -c 32)" >> .env.local

# Symfony: Cache optimized env
composer dump-env prod

# Cache vorab warmlaufen lassen (erstellt alle nötigen Files)
php bin/console cache:warmup --env=prod

# Erstelle Messenger Datenbank
# php bin/console doctrine:database:create

# Symfony: Database erstellen und Migrations ausführen, ist basically das selbe
# als wenn die DB existiert. Dient hier als Vorlage für spätere mögliche Erweiterungen.
php bin/console doctrine:migrations:migrate --no-interaction

echo "==> Database initialized successfully"

chown -R www-data:www-data ./var

# Führe den eigentlichen Container-Befehl aus (wenn vorhanden)
exec "$@"
