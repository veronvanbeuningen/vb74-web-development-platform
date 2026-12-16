#!/usr/bin/env bash
set -euo pipefail
: "${BASE_URL:?BASE_URL is required}"
curl --fail --silent --show-error --location "$BASE_URL" >/dev/null
echo "Smoke test passed: $BASE_URL"
