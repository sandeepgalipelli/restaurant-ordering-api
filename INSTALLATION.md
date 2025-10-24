# Installation Guide

## Prerequisites

- Docker Desktop installed and running
- 2GB free RAM
- Ports 8000, 3306, 8080 available

---

## Installation

### Single Command Setup

```bash
cd C:/restaurant-ordering-api
docker-compose up -d --build
```

**That's it!** The setup is completely automated.

---

## What Happens Automatically

When you run `docker-compose up`, the system will:

1. ✅ Build the Docker containers
2. ✅ Start MySQL database
3. ✅ Wait for MySQL to be ready
4. ✅ Install Composer dependencies
5. ✅ Create .env configuration
6. ✅ Generate application key
7. ✅ Run database migrations
8. ✅ Seed sample data
9. ✅ Optimize Laravel application
10. ✅ Start the API server

---

## Verify Installation

### Check Services Status
```bash
docker-compose ps
```

All three services should show as running:
- `restaurant-api` (Up)
- `restaurant-mysql` (Up, healthy)
- `restaurant-phpmyadmin` (Up)

### Test the API
```bash
curl http://localhost:8000/api/orders/active
```

Expected response:
```json
{
  "active_orders_count": 3,
  "kitchen_capacity": 5,
  "orders": [...]
}
```

### Access PHPMyAdmin
Open browser: http://localhost:8080
- Username: `root`
- Password: `secret`

---

## Common Commands

### Start
```bash
docker-compose up -d
```

### Stop
```bash
docker-compose down
```

### Restart
```bash
docker-compose restart
```

### View Logs
```bash
# All services
docker-compose logs -f

# Specific service
docker-compose logs -f app
docker-compose logs -f mysql
```

### Rebuild After Changes
```bash
docker-compose up -d --build
```

### Complete Reset
```bash
docker-compose down -v
docker-compose up -d --build
```

---

## Troubleshooting

### Issue: Port 8000 already in use

**Solution:** Change the port in `docker-compose.yml`

```yaml
services:
  app:
    ports:
      - "8001:80"  # Changed from 8000
```

Then restart: `docker-compose restart`

### Issue: MySQL not starting

**Solution:** Check logs and restart

```bash
docker-compose logs mysql
docker-compose restart mysql
```

### Issue: Permission errors

**Solution:** Fix permissions

```bash
docker-compose exec app chown -R www-data:www-data storage bootstrap/cache
docker-compose exec app chmod -R 775 storage bootstrap/cache
```

### Issue: Application not responding

**Solution:** Check logs and rebuild

```bash
docker-compose logs app
docker-compose down
docker-compose up -d --build
```

---

## Running Tests

```bash
# All tests
docker-compose exec app php artisan test

# Unit tests
docker-compose exec app php artisan test --testsuite=Unit

# Feature tests
docker-compose exec app php artisan test --testsuite=Feature
```

---

## Database Management

### Access MySQL CLI
```bash
docker-compose exec mysql mysql -u root -p restaurant_orders
```
Password: `secret`

### Reset Database
```bash
docker-compose exec app php artisan migrate:fresh --seed
```

### Database Backup
```bash
docker-compose exec mysql mysqldump -u root -psecret restaurant_orders > backup.sql
```

### Database Restore
```bash
docker-compose exec -T mysql mysql -u root -psecret restaurant_orders < backup.sql
```

---

## Configuration Changes

### Change Kitchen Capacity

Edit `docker-compose.yml`:
```yaml
environment:
  - KITCHEN_CAPACITY=10
```

Restart: `docker-compose restart app`

### Change Database Password

Edit `docker-compose.yml`:
```yaml
services:
  mysql:
    environment:
      MYSQL_ROOT_PASSWORD: your_new_password
  app:
    environment:
      - DB_PASSWORD=your_new_password
  phpmyadmin:
    environment:
      PMA_PASSWORD: your_new_password
```

Then: `docker-compose down -v && docker-compose up -d --build`

---

## Development Workflow

### Make Code Changes

1. Edit files in your IDE
2. Rebuild container:
   ```bash
   docker-compose up -d --build
   ```

### Clear Laravel Cache
```bash
docker-compose exec app php artisan config:clear
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan route:clear
```

### Run New Migrations
```bash
docker-compose exec app php artisan migrate
```

### Access Container Shell
```bash
docker-compose exec app bash
```

---

## Production Deployment

For production, update `docker-compose.yml`:

```yaml
environment:
  - APP_ENV=production
  - APP_DEBUG=false
  - DB_PASSWORD=strong_password_here
  - MYSQL_ROOT_PASSWORD=strong_password_here
```

Remove PHPMyAdmin:
```yaml
# Comment out or remove phpmyadmin service
```

Use HTTPS and add authentication middleware.

---

## Uninstallation

```bash
# Stop and remove containers
docker-compose down

# Remove volumes (deletes database data)
docker-compose down -v

# Remove Docker images
docker rmi restaurant-ordering-api_app mysql:8.0 phpmyadmin:latest
```

---

## Next Steps

1. ✅ Installation complete
2. Read [README.md](README.md) for API documentation
3. Import `Restaurant-API.postman_collection.json` into Postman
4. Review test files for usage examples
5. Start building your application!

---

**Need help?** Check [README.md](README.md) for full documentation.
