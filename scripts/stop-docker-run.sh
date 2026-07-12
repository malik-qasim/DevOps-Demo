#!/usr/bin/env bash
set -euo pipefail

docker rm -f devops-helpdesk-app devops-helpdesk-db >/dev/null 2>&1 || true

echo "Stopped app and database containers."
echo "Persistent database volume remains: devops-helpdesk-db-data"
echo "To delete data also, run: docker volume rm devops-helpdesk-db-data"
