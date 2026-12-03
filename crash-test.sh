#!/usr/bin/env bash
# Usage: ./crashkill.sh <service>   e.g. ./crashkill.sh backend

SERVICE="${1:?Usage: $0 <service name>}"

# Get the container ID for this compose service
CID=$(docker compose ps -q "$SERVICE")
[ -z "$CID" ] && { echo "Service '$SERVICE' is not running"; exit 1; }

# Get the container's main process ID as the host sees it
PID=$(docker inspect -f '{{.State.Pid}}' "$CID")

# Kill it from the host (the PID-1 protection only applies inside the container)
sudo kill -9 "$PID"

# Show what Docker did after the crash
sleep 15
docker inspect -f '{{.Name}} exit={{.State.ExitCode}} restarts={{.RestartCount}} status={{.State.Status}} health={{.State.Health.Status}}' "$CID"
