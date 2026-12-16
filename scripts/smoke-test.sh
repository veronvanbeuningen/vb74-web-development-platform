#!/usr/bin/env bash
set -euo pipefail
: "${BASE_URL:?BASE_URL is required}"
body_file="$(mktemp)"
trap 'rm -f "$body_file"' EXIT

curl --fail --silent --show-error --location "${BASE_URL%/}/" -o "$body_file"

if ! grep -q 'VB74 Web Development Platform' "$body_file"; then
  echo "Smoke test failed: expected VB74 page title/content was not found at ${BASE_URL%/}/" >&2
  exit 1
fi

if ! grep -q 'TESTOMGEVING' "$body_file"; then
  echo "Smoke test failed: TESTOMGEVING marker was not found at ${BASE_URL%/}/" >&2
  exit 1
fi

echo "Smoke test passed: VB74 TEST page is served at ${BASE_URL%/}/"
