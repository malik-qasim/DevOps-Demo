#!/usr/bin/env bash
set -euo pipefail

required_files=(
  "Dockerfile"
  "docker-compose.yml"
  "Jenkinsfile"
  "app/public/index.php"
  "app/public/dashboard.php"
  "app/src/validation.php"
  "app/tests/validation_test.php"
  "database/init.sql"
  "monitoring/prometheus/prometheus.yml"
  "monitoring/prometheus/alerts.yml"
  "monitoring/alertmanager/alertmanager.yml"
)

for file in "${required_files[@]}"; do
  test -f "$file" || { echo "Missing required file: $file"; exit 1; }
done

grep -q "HelpdeskPageSlow" monitoring/prometheus/alerts.yml
grep -q "validate_ticket" app/tests/validation_test.php
grep -q "docker build" Jenkinsfile
grep -q "emailext" Jenkinsfile

echo "Project structure validation passed."
