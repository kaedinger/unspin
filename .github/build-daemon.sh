#!/bin/bash
# Compiles unspind in Canonical's plain Ubuntu image (newest LTS). GitHub's
# runner image uses Ubuntu's amd64v3 package variant: its glibc start-up file
# (Scrt1.o) marks every program it links as needing an x86-64-v3 CPU.
set -euo pipefail
cd "$(dirname "$0")/.."
docker run --rm -v "$PWD:/src" -w /src -e HOST_IDS="$(id -u):$(id -g)" ubuntu:latest bash -c '
  set -euo pipefail
  head -1 /etc/os-release
  apt-get update -qq
  DEBIAN_FRONTEND=noninteractive apt-get install -y -qq --no-install-recommends g++ make >/dev/null
  g++ --version | head -1
  make build-daemon
  chown "$HOST_IDS" usr/local/sbin/unspind'
