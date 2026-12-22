#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

cmd="${1:-verify-all}"

run_lint() {
  find . \( -path ./vendor -o -path ./node_modules -o -path ./.git \) -prune -o -type f -name '*.php' -print0 \
    | xargs -0 -n1 php -l >/dev/null
  if [ -f lib/wenpai-admin-ui/VENDOR_MANIFEST.sha256 ]; then
    (cd lib/wenpai-admin-ui && grep -v '^#' VENDOR_MANIFEST.sha256 | sha256sum -c - >/dev/null)
  fi
  if [ -f lib/wenpai-admin-ui/scripts/wenpai-admin-lint.py ]; then
    python3 lib/wenpai-admin-ui/scripts/wenpai-admin-lint.py --plugin-root "$ROOT" --strict >/dev/null
  fi
  if [ -f scripts/public-docs-gate.py ]; then
    python3 scripts/public-docs-gate.py >/dev/null
  fi
  echo "LINT PASS (wpdate)"
}

run_test() {
  found=0
  for test_file in tests/test-*.php tests/unit-*.php; do
    [ -f "$test_file" ] || continue
    found=1
    php "$test_file"
  done
  if [ "$found" -eq 0 ]; then
    echo "No tests/test-*.php found" >&2
    exit 1
  fi
  echo "TEST PASS (wpdate)"
}

run_package() {
  out_dir="${GATE_OUTPUT_DIR:-/tmp/wenpai-gate-pkg/wpdate}"
  mkdir -p "$out_dir"
  python3 scripts/build-candidate.py --output-dir "$out_dir"
  echo "PACKAGE PASS (wpdate)"
}

case "$cmd" in
  lint) run_lint ;;
  test) run_test ;;
  package) run_package ;;
  verify-all)
    run_lint
    run_test
    run_package
    echo "VERIFY-ALL PASS (wpdate)"
    ;;
  *)
    echo "Usage: $0 {lint|test|package|verify-all}" >&2
    exit 2
    ;;
esac
