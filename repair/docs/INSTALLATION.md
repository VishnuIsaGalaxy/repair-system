# Installation Guide / คู่มือการติดตั้ง

## Prerequisites / ความต้องการ

- Apache/Nginx Web Server
- PHP 8.2 or Higher
- MySQL 8.0 or Higher
- Modern Web Browser (Chrome, Firefox, Safari, Edge)

## Step-by-Step Installation

### 1. Prepare Web Server

#### For XAMPP Users:
```bash
# Windows
# Place project in: C:\xampp\htdocs\test

# Linux
# Place project in: /opt/lampp/htdocs/test

# macOS
# Place project in: /Applications/XAMPP/xamppfiles/htdocs/test
```

#### For Direct Server:
```bash
# Copy project to web root
cp -r test /var/www/html/
```

### 2. Create Database

#### Method A: Using MySQL Command Line
```bash
# Login to MySQL
mysql -u root -p

# Execute SQL file
SOURCE /path/to/database/schema.sql;

# Verify database created
SHOW DATABASES;
USE ois_system;
SHOW TABLES;
```

#### Method B: Using phpMyAdmin
1. Open http://localhost/phpmyadmin
2. Click "New" in left panel
3. Database name: `ois_system`
4. Collation: `utf8mb4_unicode_ci`
5. Click "Create"
6. Go to "Import" tab
7. Select `database/schema.sql`
8. Click "Import"

#### Method C: Using Command Line
```bash
# Create database and import
mysql -u root -p -e "CREATE DATABASE ois_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p ois_system < database/schema.sql
```

### 3. Configure Application

#### Edit `config/database.php`
```php
<?php
// Database credentials
define('DB_HOST', 'localhost');      // Database host
define('DB_USER', 'root');           // Database user
define('DB_PASS', '');               // Database password
define('DB_NAME', 'ois_system');     // Database name
define('DB_CHARSET', 'utf8mb4');

// Example with different credentials:
// define('DB_USER', 'ois_user');
// define('DB_PASS', 'strong_password_123');
```

#### Edit `config/config.php`
```php
<?php
// Application Settings
define('APP_NAME', 'Organization Information System');
define('APP_URL', 'http://localhost/test');  // Change to your domain
define('APP_ENV', 'development');             // Use 'production' on live server

// Email Configuration (Gmail Example)
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
define('MAIL_FROM_EMAIL', 'noreply@organization.com');
define('MAIL_FROM_NAME', 'Organization Name');
```

### 4. Set Folder Permissions

#### Linux/Mac
```bash
# Navigate to project directory
cd /path/to/test

# Set permissions
chmod 755 public/uploads
chmod 755 logs
chmod 755 tmp
chmod 644 config/database.php
chmod 644 config/config.php

# If issues persist, try:
chmod -R 755 public
chmod -R 755 app
chmod -R 777 logs
```

#### Windows
```bash
# Right-click folders → Properties → Security → Edit
# Add Full Control for IIS_IUSRS or Users group
```

### 5. Create Admin User

#### Option A: Using Provided Script
```bash
# Run the seed script
# File: seed_admin_user.php
# Access: http://localhost/test/seed_admin_user.php
```

#### Option B: Manual SQL Insert
```sql
USE ois_system;

-- Insert admin user (password: admin@123)
INSERT INTO users (username, email, password, full_name, role, status) VALUES 
('admin', 'admin@organization.com', '$2y$10$...hashed_password...', 'Administrator', 'Admin', 'active');

-- Get hashed password:
-- PHP: echo password_hash('admin@123', PASSWORD_BCRYPT, ['cost' => 10]);
```

#### Option C: Using Reset Script
```php
<?php
// reset_admin_password.php
$hashedPassword = password_hash('admin@123', PASSWORD_BCRYPT, ['cost' => 10]);
echo "Hash: " . $hashedPassword;
// Then use the hash in INSERT statement above
?>
```

### 6. Verify Installation

#### Check Database Connection
```bash
# Access: http://localhost/test/
# Check browser console for any errors
# Look at logs/php_errors.log for issues
```

#### Test Login
- URL: http://localhost/test/login.php
- Username: admin
- Password: admin@123

#### Verify Database
```bash
mysql -u root -p
USE ois_system;
SELECT COUNT(*) FROM users;
SELECT * FROM users;
```

### 7. Initial Configuration

After successful login:

1. **Change Admin Password**
   - Click Admin Menu → Change Password
   - Enter new strong password

2. **Configure Organization Settings**
   - Go to Settings → System Settings
   - Enter organization name, logo, contact info

3. **Setup Email**
   - Go to Settings → Email Configuration
   - Test email sending

4. **Create Initial Users**
   - Go to Users Management
   - Create director, manager, and staff accounts

5. **Setup Departments**
   - Go to Organization → Departments
   - Create organization structure

6. **Create Personnel Records**
   - Go to Personnel Management
   - Start adding employee records

## Production Deployment / การจัดใช้บนเซิร์ฟเวอร์แบบจริง

### Pre-Deployment Checklist

```bash
# 1. Disable Debug Mode
# config/config.php
define('APP_DEBUG', false);
define('APP_ENV', 'production');

# 2. Enable HTTPS
define('SESSION_SECURE', true);

# 3. Update APP_URL
define('APP_URL', 'https://yourdomain.com');

# 4. Set Strong Database Password
# Update database credentials

# 5. Update Email Configuration
# Use production email service

# 6. Backup Database
mysqldump -u root -p ois_system > backup_pre_deployment.sql

# 7. Set Proper Permissions
chmod 750 config
chmod 644 config/database.php
chmod 755 public/uploads
chmod 755 logs

# 8. Update .htaccess if needed
# Enable mod_rewrite on Apache
```

### Deploy to Linux Server

```bash
# 1. SSH into server
ssh user@server.com

# 2. Navigate to web directory
cd /var/www/html

# 3. Clone/upload project
git clone <repo> test
# or
scp -r test user@server.com:/var/www/html/

# 4. Set permissions
cd test
chmod -R 755 public
chmod -R 755 app
chmod -R 777 logs
chmod 755 config

# 5. Update configuration
nano config/database.php  # Edit database credentials
nano config/config.php    # Edit APP_URL and other settings

# 6. Test installation
curl http://yourdomain.com/test/login.php
```

### Deploy to Shared Hosting

1. Upload files via FTP/SFTP to public_html or subdirectory
2. Create database via hosting control panel (cPanel, Plesk)
3. Import schema.sql using phpMyAdmin
4. Configure `config/database.php` with hosting credentials
5. Set folder permissions via FTP properties
6. Access application via browser

### SSL Certificate Setup

```bash
# Using Let's Encrypt with Certbot
sudo certbot certonly --apache -d yourdomain.com

# Update Apache config
# Include certificate paths in VirtualHost
```

## Troubleshooting Installation Issues

### Issue: Database Connection Failed
**Solution:**
- Verify MySQL is running: `sudo systemctl status mysql`
- Check credentials in `config/database.php`
- Test connection: `mysql -u root -p -h localhost ois_system`

### Issue: Folder Permission Denied
**Solution:**
```bash
# Check current permissions
ls -la

# Fix permissions
sudo chown -R www-data:www-data .
chmod 755 public/uploads logs tmp
chmod 644 config/*.php
```

### Issue: White Blank Page on Login
**Solution:**
- Check `logs/php_errors.log`
- Enable APP_DEBUG in config/config.php
- Check database connection
- Verify PHP version (8.2+)

### Issue: Session Not Working
**Solution:**
- Check tmp folder is writable
- Check SESSION_SECURE setting
- Clear browser cookies
- Check PHP session settings

### Issue: File Upload Not Working
**Solution:**
- Verify upload folder permissions (chmod 755)
- Check upload_max_filesize in php.ini
- Check post_max_size in php.ini
- Verify MAX_UPLOAD_SIZE constant

### Issue: Email Not Sending
**Solution:**
- Test SMTP credentials
- Check firewall/port blocking
- Enable less secure apps (Gmail)
- Check mail logs: `/var/log/mail.log`

## Maintenance Tasks / งานบำรุงรักษา

### Daily
- Monitor system logs
- Check error logs
- Verify backups completed

### Weekly
- Review user activity
- Check system performance
- Update security patches

### Monthly
- Full database backup
- Security audit
- Performance analysis
- User access review

### Yearly
- Complete system audit
- Database optimization
- Documentation update
- License/credential review

## Backup & Recovery

### Automated Backup
```bash
# Add to crontab for daily backup
0 2 * * * mysqldump -u root -p'password' ois_system > /backups/ois_$(date +\%Y\%m\%d).sql
```

### Manual Backup
```bash
mysqldump -u root -p ois_system > ois_backup_$(date +%Y%m%d_%H%M%S).sql
```

### Restore from Backup
```bash
mysql -u root -p ois_system < ois_backup_20260703.sql
```

## Performance Optimization

### Database Optimization
```sql
-- Optimize tables
OPTIMIZE TABLE users;
OPTIMIZE TABLE personnel;
OPTIMIZE TABLE documents;
-- Run all tables: OPTIMIZE TABLE ois_system.*;
```

### PHP Configuration
```ini
# php.ini
memory_limit = 256M
max_execution_time = 300
upload_max_filesize = 50M
post_max_size = 50M
```

### Apache Configuration
```apache
# Enable compression
<IfModule mod_deflate.c>
  AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript
</IfModule>

# Enable caching
<IfModule mod_expires.c>
  ExpiresActive On
  ExpiresByType image/jpg "access plus 1 year"
  ExpiresByType image/gif "access plus 1 year"
  ExpiresByType image/png "access plus 1 year"
  ExpiresByType text/css "access plus 1 year"
  ExpiresByType application/javascript "access plus 1 year"
</IfModule>
```

---

**Need Help?** See README.md or contact system administrator.
