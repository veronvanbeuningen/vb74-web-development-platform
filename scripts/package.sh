#!/usr/bin/env bash
set -euo pipefail
APP_TYPE="${APP_TYPE:-static}"
rm -rf release && mkdir -p release
case "$APP_TYPE" in
  static|php|wordpress) cp -a site/. release/ ;;
  node) (cd site && npm run build); if [[ -d site/dist ]]; then cp -a site/dist/. release/; elif [[ -d site/build ]]; then cp -a site/build/. release/; else echo 'Expected site/dist or site/build' >&2; exit 1; fi ;;
  *) echo "Unsupported APP_TYPE: $APP_TYPE" >&2; exit 2 ;;
esac
test -n "$(find release -mindepth 1 -print -quit)"
