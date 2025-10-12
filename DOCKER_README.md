# Docker Setup for Concert Tracker

This guide will help you run the Concert Tracker application using Docker containers.

## Prerequisites

- Docker Desktop installed on your system
  - **Windows/Mac**: Download from https://www.docker.com/products/docker-desktop
  - **Linux**: Install Docker Engine and Docker Compose

## Quick Start (3 Simple Steps)

### 1. Navigate to Project Directory
```bash
cd /Users/barisyayci/Desktop/bilcant/kağan_proje
```

### 2. Start the Application
```bash
docker-compose up -d
```

This command will:
- Build the PHP Apache web server
- Start MySQL database server
- Start phpMyAdmin for database management
- Automatically import the database schema with demo data

### 3. Access the Application

Once the containers are running, you can access:

- **Main Application**: http://localhost:8080
- **phpMyAdmin**: http://localhost:8081
  - Server: `db`
  - Username: `concert_user`
  - Password: `concert_pass`

## Demo Accounts

Login with these credentials (password for all: `admin123`):

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@concerttracker.com | admin123 |
| Organizer | livemusicinc@example.com | admin123 |
| Attendee | alice@example.com | admin123 |

## Container Services

The application runs with 3 services:

### 1. Web Server (concert_tracker_web)
- **Port**: 8080
- **Technology**: Apache with PHP 8.1
- **URL**: http://localhost:8080

### 2. Database (concert_tracker_db)
- **Port**: 3306
- **Technology**: MySQL 8.0
- **Database Name**: concert_tracker
- **Username**: concert_user
- **Password**: concert_pass
- **Root Password**: rootpass

### 3. phpMyAdmin (concert_tracker_phpmyadmin)
- **Port**: 8081
- **URL**: http://localhost:8081
- **Purpose**: Database management interface

## Common Docker Commands

### Start the Application
```bash
docker-compose up -d
```

### Stop the Application
```bash
docker-compose down
```

### Stop and Remove All Data (including database)
```bash
docker-compose down -v
```

### View Running Containers
```bash
docker-compose ps
```

### View Application Logs
```bash
# All services
docker-compose logs -f

# Web server only
docker-compose logs -f web

# Database only
docker-compose logs -f db
```

### Restart Services
```bash
# Restart all services
docker-compose restart

# Restart specific service
docker-compose restart web
```

### Rebuild Containers (after code changes)
```bash
docker-compose down
docker-compose build
docker-compose up -d
```

## Troubleshooting

### Port Already in Use

If you get an error about ports already in use, you can:

**Option 1**: Stop the conflicting service
```bash
# For Mac/Linux (stop Apache)
sudo apachectl stop

# For Windows (stop XAMPP/WAMP)
# Stop the services from XAMPP/WAMP control panel
```

**Option 2**: Change the ports in `docker-compose.yml`
```yaml
services:
  web:
    ports:
      - "9090:80"  # Change from 8080 to 9090

  phpmyadmin:
    ports:
      - "9091:80"  # Change from 8081 to 9091
```

### Database Connection Issues

If you see database connection errors:

1. **Wait a moment**: The MySQL container needs 20-30 seconds to initialize on first run
2. **Check database status**:
   ```bash
   docker-compose logs db
   ```
3. **Restart the web container**:
   ```bash
   docker-compose restart web
   ```

### Clear Everything and Start Fresh

```bash
# Stop and remove containers, networks, and volumes
docker-compose down -v

# Remove images
docker rmi concert_tracker_web

# Start again
docker-compose up -d
```

### View Database Inside Container

```bash
docker exec -it concert_tracker_db mysql -u concert_user -pconcert_pass concert_tracker
```

Then you can run SQL queries:
```sql
SHOW TABLES;
SELECT * FROM users;
EXIT;
```

## File Uploads

Uploaded event posters are stored in the `uploads/` directory on your host machine and are automatically synced with the container.

## Development Workflow

When developing:

1. **Edit files** on your local machine (they're automatically synced to the container)
2. **Refresh browser** to see changes (PHP files don't require rebuild)
3. **Rebuild only if** you modify:
   - `Dockerfile`
   - `docker-compose.yml`
   - PHP extensions or server configuration

## Stopping the Application

### Temporary Stop (Preserves Data)
```bash
docker-compose stop
```

### Complete Shutdown (Preserves Data)
```bash
docker-compose down
```

### Remove Everything (Data Will Be Lost)
```bash
docker-compose down -v
```

## Production Deployment

For production deployment with Docker:

1. Update database credentials in `docker-compose.yml`
2. Disable error display in `.htaccess`:
   ```apache
   php_flag display_errors Off
   php_flag display_startup_errors Off
   ```
3. Use environment-specific configuration
4. Set up SSL/TLS certificates
5. Use Docker secrets for sensitive data
6. Consider using Docker Swarm or Kubernetes for orchestration

## System Requirements

- **RAM**: Minimum 2GB, Recommended 4GB
- **Disk Space**: Minimum 2GB free
- **CPU**: 2 cores recommended

## Network Architecture

```
┌─────────────────────┐
│   Your Browser      │
│   localhost:8080    │
└──────────┬──────────┘
           │
           ▼
┌─────────────────────┐     ┌─────────────────────┐
│   Web Container     │────▶│   DB Container      │
│   Apache + PHP      │     │   MySQL 8.0         │
│   Port: 80 → 8080   │     │   Port: 3306        │
└─────────────────────┘     └─────────────────────┘
           │
           │
┌─────────────────────┐
│  phpMyAdmin         │
│  Port: 80 → 8081    │
└─────────────────────┘
```

## Additional Features

### Custom Configuration

Edit `docker-compose.yml` to customize:
- Port mappings
- Database credentials
- Container names
- Volume mounts

### Backup Database

```bash
docker exec concert_tracker_db mysqldump -u concert_user -pconcert_pass concert_tracker > backup.sql
```

### Restore Database

```bash
docker exec -i concert_tracker_db mysql -u concert_user -pconcert_pass concert_tracker < backup.sql
```

## Support

For issues specific to Docker setup:
1. Check Docker Desktop is running
2. Verify no port conflicts
3. Check Docker logs for errors
4. Ensure sufficient disk space and memory

## Next Steps

After the application is running:
1. Browse to http://localhost:8080
2. Login with one of the demo accounts
3. Explore the different user roles (Admin, Organizer, Attendee)
4. Test event creation, approval, and registration workflows
5. Check the JSON APIs at:
   - http://localhost:8080/public/api_events.php
   - http://localhost:8080/public/api_organizer_events.php?organizer_id=2

---

**Happy Coding!** 🎵🎉
