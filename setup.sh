#!/usr/bin/env bash
set -euo pipefail

if ! command -v docker >/dev/null 2>&1; then
  echo "Docker is required. Install Docker before running this script."
  exit 1
fi

if ! docker compose version >/dev/null 2>&1; then
  echo "Docker Compose v2 is required."
  exit 1
fi

if [ ! -f .env ]; then
  cp .env.example .env
  echo "Created .env from .env.example. Edit Docker Hub and email values before Jenkins deployment."
fi

docker compose up -d --build

echo ""
echo "DevOps Helpdesk is starting."
echo "App:          http://localhost:8081"
echo "Health:       http://localhost:8081/health.php"
echo "Prometheus:   http://localhost:9090"
echo "Alertmanager: http://localhost:9093"
echo ""
echo "Demo login: demo@example.com / password"

