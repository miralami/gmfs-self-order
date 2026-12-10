#!/usr/bin/env bash
# Per-commit measurement for the PPR-04 development log.
# Usage (from the repo root): bash scripts/devlog-measure.sh <TASK-ID>
set -u

id="${1:?usage: bash scripts/devlog-measure.sh <TASK-ID>}"
root="$(cd "$(dirname "$0")/.." && pwd)"
out="$root/docs/devlog/runs/$id.txt"
mkdir -p "$(dirname "$out")"

{
  echo "task: $id"
  echo "date: $(date -u +%Y-%m-%dT%H:%M:%SZ)"
  echo "parent: $(git -C "$root" rev-parse --short HEAD)"
  echo
  echo "## php artisan test"
  (cd "$root/backend" && php artisan test 2>&1 | tail -n 5)
  echo
  echo "## pint --test"
  (cd "$root/backend" && vendor/bin/pint --test app config database routes tests 2>&1 | tail -n 3)
} > "$out"

cat "$out"
