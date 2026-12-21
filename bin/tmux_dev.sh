#!/usr/bin/env bash
# EmberNet Dev Session
# Startet eine vollständige Tmux-Session für EmberNet
# Usage: ./embernet-session.sh

SESSION="embernet"
PROJECT="$HOME/Projekte/EmberNet"

# Bereits laufende Session wiederverwenden
if tmux has-session -t "$SESSION" 2>/dev/null; then
    echo "Session '$SESSION' läuft bereits – verbinde..."
    tmux attach-session -t "$SESSION"
    exit 0
fi

# ─────────────────────────────────────────────
# Window 1: editor
# Neovim groß links, Shell-Pane rechts
# ─────────────────────────────────────────────
tmux new-session -d -s "$SESSION" -n "editor" -c "$PROJECT"
tmux send-keys -t "$SESSION:editor" "nvim ." Enter

# Pane rechts (20% Breite) – Schnell-Shell
tmux split-window -t "$SESSION:editor" -h -p 20 -c "$PROJECT"
# Pane bleibt leer und wartet auf Eingaben

# Fokus zurück auf Neovim
tmux select-pane -t "$SESSION:editor.left"

# ─────────────────────────────────────────────
# Window 2: services
# Oben: docker ps live, Unten: docker exec Shell
# ─────────────────────────────────────────────
tmux new-window -t "$SESSION" -n "services" -c "$PROJECT"
tmux send-keys -t "$SESSION:services" "watch -n 2 docker ps --format 'table {{.Names}}\t{{.Status}}\t{{.Ports}}'" Enter

# Pane unten (60% Höhe) – docker exec Shell
tmux split-window -t "$SESSION:services" -v -p 60 -c "$PROJECT"
tmux send-keys -t "$SESSION:services.bottom" "# docker exec -it embernet-<service>-dev bash" ""

# ─────────────────────────────────────────────
# Window 3: logs
# Drei Panes nebeneinander: core-api | ai | hub
# ─────────────────────────────────────────────
tmux new-window -t "$SESSION" -n "logs" -c "$PROJECT"
tmux send-keys -t "$SESSION:logs" "# Warte auf Container... dann: docker logs -f embernet-core-api-dev" ""

tmux split-window -t "$SESSION:logs" -h -p 66 -c "$PROJECT"
tmux send-keys -t "$SESSION:logs" "# docker logs -f embernet-ai-dev" ""

tmux split-window -t "$SESSION:logs" -h -p 50 -c "$PROJECT"
tmux send-keys -t "$SESSION:logs" "# docker logs -f embernet-hub-dev" ""

# Layout ausrichten
tmux select-layout -t "$SESSION:logs" even-horizontal

# ─────────────────────────────────────────────
# Window 4: git
# Einfaches Git-Fenster im Projektroot
# ─────────────────────────────────────────────
tmux new-window -t "$SESSION" -n "git" -c "$PROJECT"
tmux send-keys -t "$SESSION:git" "git log --oneline --graph --all -20" Enter

# ─────────────────────────────────────────────
# Zurück zu Window 1 (editor) und verbinden
# ─────────────────────────────────────────────
tmux select-window -t "$SESSION:editor"
tmux attach-session -t "$SESSION"
