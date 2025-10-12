#!/bin/bash

echo "=========================================="
echo "  Concert Tracker - Docker Launcher"
echo "=========================================="
echo ""

# Check if Docker is installed
if ! command -v docker &> /dev/null; then
    echo "❌ Docker is not installed!"
    echo "Please install Docker Desktop from https://www.docker.com/products/docker-desktop"
    exit 1
fi

# Check if Docker is running
if ! docker info &> /dev/null; then
    echo "❌ Docker is not running!"
    echo "Please start Docker Desktop and try again."
    exit 1
fi

echo "✅ Docker is installed and running"
echo ""

# Check if containers are already running
if docker-compose ps | grep -q "Up"; then
    echo "⚠️  Containers are already running!"
    echo ""
    echo "Choose an option:"
    echo "1) Restart containers"
    echo "2) Stop containers"
    echo "3) View logs"
    echo "4) Cancel"
    read -p "Enter choice [1-4]: " choice

    case $choice in
        1)
            echo "🔄 Restarting containers..."
            docker-compose restart
            ;;
        2)
            echo "🛑 Stopping containers..."
            docker-compose down
            echo "✅ Containers stopped successfully"
            exit 0
            ;;
        3)
            echo "📋 Viewing logs (Press Ctrl+C to exit)..."
            docker-compose logs -f
            exit 0
            ;;
        4)
            echo "Cancelled."
            exit 0
            ;;
        *)
            echo "Invalid choice. Exiting."
            exit 1
            ;;
    esac
else
    echo "🚀 Starting Concert Tracker..."
    echo ""

    # Start containers
    docker-compose up -d

    if [ $? -eq 0 ]; then
        echo ""
        echo "✅ Application started successfully!"
        echo ""
        echo "=========================================="
        echo "  Access URLs"
        echo "=========================================="
        echo "🌐 Main Application:  http://localhost:8080"
        echo "🗄️  phpMyAdmin:        http://localhost:8081"
        echo ""
        echo "=========================================="
        echo "  Demo Accounts (Password: admin123)"
        echo "=========================================="
        echo "👤 Admin:     admin@concerttracker.com"
        echo "🏢 Organizer: livemusicinc@example.com"
        echo "🎫 Attendee:  alice@example.com"
        echo ""
        echo "=========================================="
        echo "⏳ Please wait 20-30 seconds for the database to initialize..."
        echo ""
        echo "To stop the application, run: docker-compose down"
        echo "To view logs, run: docker-compose logs -f"
        echo "=========================================="
    else
        echo ""
        echo "❌ Failed to start the application"
        echo "Please check the error messages above"
        exit 1
    fi
fi
