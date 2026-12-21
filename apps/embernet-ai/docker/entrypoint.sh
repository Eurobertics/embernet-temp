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

# Ollama starten
ollama serve &
OLLAMA_PID=$!

# Warten bis Ollama ready
echo "Waiting for Ollama..."
until curl -s http://localhost:11434 > /dev/null; do
    sleep 1
done

# Model laden falls nicht vorhanden
ollama pull llama3.2:3b

# Ollama wieder stoppen - supervisord übernimmt
kill $OLLAMA_PID
wait $OLLAMA_PID 2>/dev/null

# Ollama dauerhaft im Vordergrund starten - hält den Container am Leben
exec supervisord -c /etc/supervisord.conf
