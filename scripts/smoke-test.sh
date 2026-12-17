#!/usr/bin/env bash
set -euo pipefail
: "${BASE_URL:?BASE_URL is required}"
EXPECTED_MARKER="${EXPECTED_MARKER:-TESTOMGEVING}"
body_file="$(mktemp)"
trap 'rm -f "$body_file"' EXIT

curl --fail --silent --show-error --location "${BASE_URL%/}/" -o "$body_file"

if ! grep -q 'Muziekvereniging Eendracht' "$body_file"; then
  echo "Smoke test failed: expected VB74 page title/content was not found at ${BASE_URL%/}/" >&2
  exit 1
fi

if ! grep -q "$EXPECTED_MARKER" "$body_file"; then
  echo "Smoke test failed: expected marker '$EXPECTED_MARKER' was not found at ${BASE_URL%/}/" >&2
  exit 1
fi

echo "Smoke test passed: Eendracht Digitaal page with marker '$EXPECTED_MARKER' is served at ${BASE_URL%/}/"
