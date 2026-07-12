#!/usr/bin/env bash
set -euo pipefail

IMAGE_NAME="${DOCKERHUB_IMAGE:?Set DOCKERHUB_IMAGE, for example yourname/devops-helpdesk}"
IMAGE_TAG="${BUILD_TAG:-latest}"
APP_PORT="${APP_PORT:-8081}"
DB_NAME="${DB_NAME:-helpdesk}"
DB_USER="${DB_USER:-helpdesk}"
DB_PASSWORD="${DB_PASSWORD:-helpdesk}"
DB_ROOT_PASSWORD="${DB_ROOT_PASSWORD:-rootpassword}"
DEMO_DELAY_SECONDS="${DEMO_DELAY_SECONDS:-6}"
NETWORK="devops-helpdesk-net"
DB_VOLUME="devops-helpdesk-db-data"
INIT_SQL_PATH="${INIT_SQL_PATH:-$(pwd)/database/init.sql}"

if [ ! -f "$INIT_SQL_PATH" ]; then
  echo "Could not find database init file at $INIT_SQL_PATH"
  exit 1
fi

docker network inspect "$NETWORK" >/dev/null 2>&1 || docker network create "$NETWORK"
docker volume inspect "$DB_VOLUME" >/dev/null 2>&1 || docker volume create "$DB_VOLUME"

docker rm -f devops-helpdesk-app devops-helpdesk-db >/dev/null 2>&1 || true

docker run -d \
  --name devops-helpdesk-db \
  --network "$NETWORK" \
  --network-alias devops-helpdesk-db \
  --restart unless-stopped \
  -e MYSQL_DATABASE="$DB_NAME" \
  -e MYSQL_USER="$DB_USER" \
  -e MYSQL_PASSWORD="$DB_PASSWORD" \
  -e MYSQL_ROOT_PASSWORD="$DB_ROOT_PASSWORD" \
  -v "$DB_VOLUME:/var/lib/mysql" \
  -v "$INIT_SQL_PATH:/docker-entrypoint-initdb.d/init.sql:ro" \
  mysql:8.0

echo "Waiting for MySQL to become ready..."
for i in $(seq 1 40); do
  if docker exec devops-helpdesk-db mysqladmin ping -h localhost -p"$DB_ROOT_PASSWORD" --silent >/dev/null 2>&1; then
    echo "MySQL is ready."
    break
  fi

  if [ "$i" = "40" ]; then
    echo "MySQL did not become ready in time."
    docker logs devops-helpdesk-db || true
    exit 1
  fi

  sleep 3
done

docker run -d \
  --name devops-helpdesk-app \
  --network "$NETWORK" \
  --network-alias devops-helpdesk-app \
  --restart unless-stopped \
  -p "$APP_PORT:80" \
  -e DB_HOST=devops-helpdesk-db \
  -e DB_NAME="$DB_NAME" \
  -e DB_USER="$DB_USER" \
  -e DB_PASSWORD="$DB_PASSWORD" \
  -e DEMO_DELAY_SECONDS="$DEMO_DELAY_SECONDS" \
  "$IMAGE_NAME:$IMAGE_TAG"

echo "Waiting for app container to respond on Docker network..."
for i in $(seq 1 30); do
  if docker run --rm --network "$NETWORK" curlimages/curl:8.10.1 -fsS http://devops-helpdesk-app/health.php >/dev/null 2>&1; then
    echo "Deployment complete: http://localhost:$APP_PORT"
    exit 0
  fi

  if [ "$i" = "30" ]; then
    echo "App did not become healthy in time."
    docker ps -a --filter name=devops-helpdesk || true
    echo "--- app logs ---"
    docker logs devops-helpdesk-app || true
    echo "--- db logs ---"
    docker logs devops-helpdesk-db || true
    exit 1
  fi

  sleep 4
done
