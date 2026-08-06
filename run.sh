#!/bin/bash

echo "🐳 Starting FairNestPlan Docker Container..."
echo ""

# Change to project root directory (where this script is located)
cd "$(dirname "$0")" || exit 1

# Check if Docker is running
if ! docker info > /dev/null 2>&1; then
    echo "❌ Error: Docker is not running. starting Docker ..."
    sudo service docker start
fi

DOCKER_COMPOSE="docker compose"
echo "✓ Using Docker Compose V2 (docker compose)"

echo ""

# --- Helper: check a port and offer to stop the blocker ---
check_port() {
    local port=$1
    local label=$2

    echo "🔍 Checking port ${port} (${label})..."

    if ! lsof -Pi :${port} -sTCP:LISTEN -t >/dev/null 2>&1; then
        echo "✓ Port ${port} is free."
        return 0
    fi

    # Identify what is using the port
    local pids
    pids=$(lsof -Pi :${port} -sTCP:LISTEN -t 2>/dev/null)

    # Check if a Docker container is using it
    local container_id=""
    for pid in $pids; do
        # Walk up the process tree to find a containerd-shim or docker-proxy
        local ancestor
        ancestor=$pid
        while [ "$ancestor" != "1" ] && [ -n "$ancestor" ]; do
            comm=$(cat /proc/$ancestor/comm 2>/dev/null || echo "")
            case "$comm" in
                docker-proxy|docker-containerd-shim|containerd-shim)
                    # Find the container name from docker-proxy args
                    container_id=$(docker ps --filter publish=${port} --format '{{.ID}} {{.Names}}' 2>/dev/null | head -1)
                    break 2
                    ;;
            esac
            ancestor=$(awk '/^PPid:/{print $2}' /proc/$ancestor/status 2>/dev/null)
        done
    done

    if [ -n "$container_id" ]; then
        local cid cname
        cid=$(echo "$container_id" | awk '{print $1}')
        cname=$(echo "$container_id" | awk '{print $2}')
        echo "⚠️  Port ${port} is used by Docker container: ${cname} (${cid})"
        echo "   [1] Stop the container"
        echo "   [2] Keep it running and exit"
        read -r -p "   Choose [1/2]: " choice
        case "$choice" in
            1)
                docker stop "$cid" >/dev/null 2>&1 && echo "   ✓ Container ${cname} stopped." || { echo "   ❌ Failed to stop container."; exit 1; }
                ;;
            *)
                echo "   Exiting. Please free port ${port} and try again."
                exit 1
                ;;
        esac
    else
        # Not a Docker container – show the process info
        echo "⚠️  Port ${port} is used by:"
        lsof -Pi :${port} -sTCP:LISTEN 2>/dev/null

        # Check if it is the system MySQL/MariaDB service
        if systemctl is-active --quiet mysql 2>/dev/null || systemctl is-active --quiet mariadb 2>/dev/null; then
            local svc
            systemctl is-active --quiet mysql 2>/dev/null && svc="mysql" || svc="mariadb"
            echo "   Detected system service: ${svc}"
            echo "   [1] Stop ${svc}"
            echo "   [2] Keep it running and exit"
            read -r -p "   Choose [1/2]: " choice
            case "$choice" in
                1)
                    sudo systemctl stop "$svc"
                    sleep 2
                    if lsof -Pi :${port} -sTCP:LISTEN -t >/dev/null 2>&1; then
                        echo "   ❌ Port ${port} is still in use after stopping ${svc}."
                        lsof -Pi :${port} -sTCP:LISTEN
                        exit 1
                    fi
                    echo "   ✓ ${svc} stopped, port ${port} is now free."
                    ;;
                *)
                    echo "   Exiting. Please free port ${port} and try again."
                    exit 1
                    ;;
            esac
        else
            echo "   [1] Kill the process(es)"
            echo "   [2] Exit"
            read -r -p "   Choose [1/2]: " choice
            case "$choice" in
                1)
                    for pid in $pids; do
                        kill "$pid" 2>/dev/null
                    done
                    sleep 2
                    if lsof -Pi :${port} -sTCP:LISTEN -t >/dev/null 2>&1; then
                        echo "   ❌ Port ${port} is still in use."
                        exit 1
                    fi
                    echo "   ✓ Process stopped, port ${port} is now free."
                    ;;
                *)
                    echo "   Exiting. Please free port ${port} and try again."
                    exit 1
                    ;;
            esac
        fi
    fi
}

echo ""
check_port 8080 "HTTP"
echo ""
check_port 3306 "MySQL"
echo ""

# Create necessary directories
echo "📁 Creating necessary directories..."
mkdir -p tmp/cache/models tmp/cache/persistent tmp/cache/views tmp/sessions tmp/tests logs
chmod -Rf 777 tmp logs

# Copy app_local.php if it doesn't exist
if [ ! -f config/app_local.php ]; then
    echo "📝 Creating config/app_local.php from example..."
    cp config/app_local.example.php config/app_local.php
    
    # Update database URL to use SQLite (4 slashes for absolute path)
    sed -i "s/'url' => env('DATABASE_URL', null),/'url' => env('DATABASE_URL', 'sqlite:\/\/\/\/var\/www\/html\/tmp\/app.sqlite'),/" config/app_local.php
    
    # Generate a random salt
    RANDOM_SALT=$(openssl rand -base64 32 | tr -d "=+/" | cut -c1-64)
    sed -i "s/'salt' => env('SECURITY_SALT', '__SALT__'),/'salt' => env('SECURITY_SALT', '$RANDOM_SALT'),/" config/app_local.php
fi

# Stop any existing project containers before starting fresh
echo ""
echo "🧹 Stopping existing project containers..."
$DOCKER_COMPOSE -f docker/docker-compose.yml down 2>/dev/null || true

# Build (if needed) and start containers
echo ""
echo "🚀 Building (if needed) and starting containers..."
$DOCKER_COMPOSE -f docker/docker-compose.yml up -d --build

# Wait for MySQL to be ready
echo ""
echo "⏳ Waiting for MySQL to be ready..."
MAX_WAIT=10
WAITED=0
while [ "$WAITED" -lt "$MAX_WAIT" ]; do
    $DOCKER_COMPOSE -f docker/docker-compose.yml exec -T db mysqladmin ping -h 127.0.0.1 -u ausfallplan -pausfallplan_secret --silent 2>/dev/null
    if [ $? -eq 0 ]; then
        echo "✓ MySQL is ready (after ${WAITED}s)."
        break
    fi
    WAITED=$((WAITED + 2))
    sleep 2
    echo "   ...waiting (${WAITED}s)"
done

if [ "$WAITED" -ge "$MAX_WAIT" ]; then
    echo "❌ MySQL did not become ready within ${MAX_WAIT}s."
    echo "   Check logs: $DOCKER_COMPOSE -f docker/docker-compose.yml logs db"
    exit 1
fi

# Fix permissions for logs and tmp (required for volume mounts)
echo ""
echo "🔧 Fixing permissions for logs and tmp directories..."
$DOCKER_COMPOSE -f docker/docker-compose.yml exec -T app chown -R www-data:www-data /var/www/html/logs /var/www/html/tmp
$DOCKER_COMPOSE -f docker/docker-compose.yml exec -T app chmod -R 777 /var/www/html/logs /var/www/html/tmp

# Run migrations
echo ""
echo "🗄️  Running database migrations..."
$DOCKER_COMPOSE -f docker/docker-compose.yml exec -T app bin/cake migrations migrate

echo ""
echo "✅ FairNestPlan is ready!"
echo ""
echo "📊 Access the application at: http://localhost:8080"
echo ""
echo "🛠️  Useful commands:"
echo "   - View logs:       $DOCKER_COMPOSE -f docker/docker-compose.yml logs -f app"
echo "   - Stop container:  $DOCKER_COMPOSE -f docker/docker-compose.yml down"
echo "   - Run tests:       $DOCKER_COMPOSE -f docker/docker-compose.yml exec app vendor/bin/phpunit"
echo "   - Shell access:    $DOCKER_COMPOSE -f docker/docker-compose.yml exec app bash"
echo ""
