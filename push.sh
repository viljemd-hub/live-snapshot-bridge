#!/bin/bash
# Usage: push.sh <image_path> <token>
set -euo pipefail
if [ $# -ne 2 ]; then
  echo "Usage: $0 <image_path> <token>" >&2
  exit 1
fi
curl -s -F "token=$2" -F "image=@$1" https://relay.cmrelay.eu/show/push.php
echo
