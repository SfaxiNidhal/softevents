#!/usr/bin/env bash
# Usage : ./demarrer.sh [start|stop|logs|admin EMAIL|reset]
set -euo pipefail
cd "$(dirname "$0")"
command -v docker >/dev/null && docker info >/dev/null 2>&1 || { echo "Démarrez Docker (Docker Desktop avec l'intégration WSL)."; exit 1; }

# Secrets générés une seule fois, jamais enregistrés dans Git
if [ ! -f docker/.env ]; then
  rand() { head -c 24 /dev/urandom | od -An -tx1 | tr -d ' \n'; }
  (umask 077; printf 'APP_SECRET=%s\nDB_PASSWORD=%s\n' "$(rand)" "$(rand)" > docker/.env)
fi
compose() { docker compose --env-file docker/.env -f docker/compose.yaml "$@"; }
PORT="${APP_PORT:-8080}"

case "${1:-start}" in
  start)
    compose build app
    compose up -d
    for _ in $(seq 1 90); do
      if compose logs app 2>/dev/null | grep -q "Application prête"; then
        echo "Application : http://localhost:$PORT"
        echo "E-mails     : http://localhost:${MAIL_PORT:-8025}"
        echo "Démo        : chef@demo.test / Demo-SoftEvents-2026"
        exit 0
      fi
      sleep 2
    done
    echo "L'application n'est pas prête :"; compose logs --tail 40 app; exit 1 ;;
  stop)  compose down ;;
  logs)  compose logs -f ;;
  admin) compose exec app php bin/console app:create-admin "${2:?adresse e-mail}" ;;
  reset) compose down -v ;;   # efface la base et les fichiers
  *) echo "Usage : $0 [start|stop|logs|admin EMAIL|reset]"; exit 1 ;;
esac
