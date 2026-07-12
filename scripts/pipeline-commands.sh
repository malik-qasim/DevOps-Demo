#!/usr/bin/env bash
set -euo pipefail

: "${DOCKERHUB_IMAGE:?Set DOCKERHUB_IMAGE, for example yourname/devops-helpdesk}"
BUILD_TAG="${BUILD_TAG:-latest}"

cp .env.example .env 2>/dev/null || true

echo "1. Build and start app environment from freshly checked out GitHub code"
docker compose up -d --build

echo "2. Run tests in a separate test container"
docker compose -f docker-compose.test.yml up --abort-on-container-exit --exit-code-from php-tests

echo "3. Shut down the temporary app/test environment"
docker compose -f docker-compose.test.yml down --remove-orphans
docker compose down --remove-orphans

echo "4. Build and push only the custom app image"
docker build -t "$DOCKERHUB_IMAGE:$BUILD_TAG" -t "$DOCKERHUB_IMAGE:latest" .
docker push "$DOCKERHUB_IMAGE:$BUILD_TAG"
docker push "$DOCKERHUB_IMAGE:latest"

echo "5. Deploy with docker run and persistent MySQL volume"
BUILD_TAG="$BUILD_TAG" scripts/deploy-docker-run.sh
