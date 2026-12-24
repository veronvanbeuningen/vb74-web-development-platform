#!/usr/bin/env bash
set -euo pipefail
APP_TYPE="${APP_TYPE:-static}"
if [[ -n "${TEST_COMMAND:-}" ]]; then bash -lc "$TEST_COMMAND"; fi
case "$APP_TYPE" in
  static) test -d site ;;
  node) test -f site/package.json; (cd site && if [[ -f package-lock.json ]]; then npm ci; else npm install; fi); (cd site && npm test --if-present) ;;
  php|wordpress) command -v php >/dev/null; find site -name '*.php' -print0 | xargs -0 -r -n1 php -l; php scripts/test-app-urls.php test-subdirectory; php scripts/test-app-urls.php production-subdirectory; php scripts/test-app-urls.php legacy-test-host ;;
  *) echo "Unsupported APP_TYPE: $APP_TYPE" >&2; exit 2 ;;
esac
echo "Configured checks passed."
