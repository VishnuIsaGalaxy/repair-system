# System Administrator Guide / คู่มือผู้ดูแลระบบ

## Overview
This guide provides comprehensive information for System Administrators to manage, maintain, and troubleshoot the Organization Information System.

---

## Table of Contents
1. Administrative Dashboard
2. User & Permission Management
3. System Configuration
4. Database Management
5. Backup & Recovery
6. Security Management
7. Performance Monitoring
8. Troubleshooting
9. Maintenance Tasks
10. Emergency Procedures

---

## 1. Administrative Dashboard

### Access Admin Panel
1. Login as **Admin** user
2. Go to: **Settings → Admin Dashboard**
3. See system health overview

### Dashboard Information
- **System Status**: Online/Offline
- **User Count**: Active users
- **Database Size**: Current size
- **Disk Space**: Available space
- **Recent Activities**: Latest system actions
- **Active Users**: Currently online

### Quick Actions
- Create backup
- Clear cache
- Check system logs
- Send notifications
- Generate reports

---

## 2. User & Permission Management

### User Management
1. Go to: **Settings → User Management**
2. See all users with:
   - Username
   - Email
   - Role
   - Last login
   - Status

### Create User
```
Process: Settings → User Management → Create User
1. Enter username (3+ chars, alphanumeric)
2. Enter email (unique, valid format)
3. Set role (Admin, Director, Manager, Officer, Staff, Guest)
4. Temporary password generated
5. User must change password on first login
```

### Bulk Operations
- **Batch import**: Upload CSV file
  ```
  CSV Format: username,email,full_name,role
  admin1,admin1@example.com,Admin User,Admin
  ```

- **Batch export**: Download user list
- **Bulk delete**: Select multiple users
- **Bulk role assignment**: Change multiple users' roles

### Role Permissions Matrix

| Feature | Admin | Director | Manager | Officer | Staff | Guest |
|---------|-------|----------|---------|---------|-------|-------|
| User Management | ✓ | ✗ | ✗ | ✗ | ✗ | ✗ |
| System Settings | ✓ | ✗ | ✗ | ✗ | ✗ | ✗ |
| View All Data | ✓ | ✓ | ✓ | ✓ | △ | ✗ |
| Approve Requests | ✓ | ✓ | ✓ | ✗ | ✗ | ✗ |
| Edit Content | ✓ | ✓ | ✓ | ✓ | △ | ✗ |
| Delete Data | ✓ | ✓ | △ | ✗ | ✗ | ✗ |
| Generate Reports | ✓ | ✓ | ✓ | ✓ | ✗ | ✗ |
| View Logs | ✓ | ✓ | ✗ | ✗ | ✗ | ✗ |

*✓ = Full access, △ = Limited access, ✗ = No access*

### Activity Logs
1. Go to: **Settings → Activity Logs**
2. View all system activities:
   - User actions
   - Login attempts
   - Data modifications
   - Deletions
3. Filter by:
   - User
   - Date range
   - Action type
   - Module
4. Export log data

---

## 3. System Configuration

### Application Settings
Go to: **Settings → System Settings**

```
Organization Name: Enter company name
Organization Address: Complete address
Organization Phone: Contact number
Organization Email: Primary email
Website URL: Organization website
```

### Email Configuration
Go to: **Settings → Email Configuration**

```
SMTP Server: smtp.gmail.com
Port: 587
Encryption: TLS
Username: your-email@gmail.com
Password: App-specific password
From Email: noreply@organization.com
From Name: Organization Name
```

**Test Email**: Click "Send Test Email" button

### Appearance Settings
- **Logo**: Upload organization logo (PNG, JPG)
- **Favicon**: Upload favicon (ICO)
- **Theme**: Choose light/dark mode
- **Color Scheme**: Select primary color
- **Font**: Choose system font

### System Maintenance
1. Go to: **Settings → Maintenance**
2. Options:
   - **Maintenance Mode**: Enable for updates
   - **Clear Cache**: Remove temporary files
   - **Optimize Database**: Defragment tables
   - **Reset Passwords**: Force reset for all users
   - **Purge Logs**: Delete old log entries

---

## 4. Database Management

### Database Backups

#### Automatic Backups
- Scheduled daily at 2:00 AM
- Stored in `/database/backups/`
- Retained for 30 days
- Configurable via cron job

#### Manual Backups
```bash
# Using mysqldump
mysqldump -u root -p'password' ois_system > backup_$(date +%Y%m%d_%H%M%S).sql

# Using system UI:
# Go to Settings → Database → Create Backup
```

#### Backup Verification
```bash
# Check backup size
ls -lh database/backups/

# Verify backup integrity
mysql -u root -p ois_system < backup_file.sql --dry-run
```

### Database Optimization
1. Go to: **Settings → Database Tools**
2. Click **Optimize Database**
3. Process:
   - Repairs corrupted tables
   - Reorganizes data
   - Reclaims space
   - Updates statistics

```sql
-- Manual optimization
OPTIMIZE TABLE users;
OPTIMIZE TABLE personnel;
OPTIMIZE TABLE documents;
-- Continue for all tables
```

### Database Monitoring
- **Size**: Current database size
- **Tables**: Number of tables
- **Records**: Total records count
- **Last Backup**: Latest backup timestamp
- **Queries**: Query performance

### Database Repair
```bash
# If corruption occurs:
mysqlcheck -u root -p ois_system --repair --optimize

# Or via UI:
# Settings → Database Tools → Repair Database
```

---

## 5. Backup & Recovery

### Backup Procedure
```bash
#!/bin/bash
# Automated backup script

BACKUP_DIR="/var/backups/ois"
DATE=$(date +%Y%m%d_%H%M%S)
DB_NAME="ois_system"
DB_USER="root"
DB_PASS="password"

# Create backup
mysqldump -u $DB_USER -p$DB_PASS $DB_NAME | gzip > $BACKUP_DIR/ois_$DATE.sql.gz

# Remove old backups (older than 30 days)
find $BACKUP_DIR -name "ois_*.sql.gz" -mtime +30 -delete

echo "Backup completed: ois_$DATE.sql.gz"
```

### Add to Crontab
```bash
# Edit crontab
crontab -e

# Add line (daily at 2 AM)
0 2 * * * /path/to/backup_script.sh
```

### Recovery Procedure
```bash
# Extract and restore
gunzip < backup_file.sql.gz | mysql -u root -p ois_system

# Or without compression
mysql -u root -p ois_system < backup_file.sql

# Verify recovery
mysql -u root -p -e "SELECT COUNT(*) FROM ois_system.users;"
```

### Off-site Backup
```bash
# Copy to remote server
scp /backups/ois_*.sql.gz user@remote.server:/backups/

# Or use cloud storage (S3, Google Drive, OneDrive)
```

---

## 6. Security Management

### Security Checklist
- [ ] Change default admin password
- [ ] Enable HTTPS/SSL certificate
- [ ] Configure firewall rules
- [ ] Set strong database password
- [ ] Enable 2FA for admin accounts
- [ ] Regular security audits
- [ ] Update all software
- [ ] Monitor login attempts
- [ ] Review audit logs
- [ ] Backup verification

### Access Control
1. **IP Whitelist**: Restrict admin access by IP
   ```
   Settings → Security → Allowed IPs
   ```

2. **Session Management**:
   - Session timeout: 60 minutes
   - Remember me: 30 days
   - Concurrent sessions: 1 per user

3. **Password Policy**:
   - Minimum length: 8 characters
   - Complexity: Mix of upper, lower, numbers, symbols
   - Expiration: 90 days (optional)
   - History: Prevent reuse of last 5 passwords

### SSL/TLS Configuration
```apache
# Apache VirtualHost
<VirtualHost *:443>
    ServerName yourdomain.com
    SSLEngine on
    SSLCertificateFile /path/to/certificate.crt
    SSLCertificateKeyFile /path/to/private.key
    SSLCertificateChainFile /path/to/chain.crt
</VirtualHost>
```

### Firewall Rules
```bash
# Allow web traffic only
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw allow 22/tcp

# Deny all other traffic
sudo ufw default deny incoming
```

### Two-Factor Authentication (2FA)
1. Go to: **Settings → Security → 2FA**
2. Enable 2FA for admin accounts
3. Users receive code via email on login
4. Must enter code to access system

### API Security
- All API endpoints require authentication
- Use Bearer tokens for API access
- Tokens expire after 24 hours
- Rate limiting: 100 requests/minute per user

---

## 7. Performance Monitoring

### System Health
1. Go to: **Settings → System Health**
2. Monitor:
   - CPU usage
   - Memory usage
   - Disk space
   - Database performance
   - PHP errors

### Performance Metrics
```
CPU Usage: < 70%
Memory: > 20% free
Disk: > 10% free
Query Time: < 1 second
Page Load: < 2 seconds
```

### Database Performance
```sql
-- Check slow queries
SELECT * FROM mysql.slow_log;

-- Check table size
SELECT table_name, ROUND(((data_length + index_length) / 1024 / 1024), 2) 
FROM information_schema.TABLES 
WHERE table_schema = 'ois_system';

-- Check indexes
SHOW INDEX FROM users;
```

### Caching
- Enable query caching in MySQL
- Use Redis for session storage
- Cache static assets (CSS, JS, Images)

```php
// PHP Configuration
// config/config.php

// Enable caching
define('CACHE_ENABLED', true);
define('CACHE_TTL', 3600); // 1 hour
```

### Load Testing
```bash
# Using Apache Bench
ab -n 1000 -c 10 http://yourdomain.com/

# Using wrk
wrk -t4 -c100 -d30s http://yourdomain.com/
```

---

## 8. Troubleshooting

### Common Issues

#### 1. Database Connection Error
```
Error: Could not connect to database
```
**Solution:**
- Check MySQL is running: `sudo service mysql status`
- Verify credentials in `config/database.php`
- Check database exists: `mysql -u root -p -e "SHOW DATABASES;"`
- Check database user permissions

#### 2. Blank Page / 500 Error
```
Error: Blank white page
```
**Solution:**
- Check error logs: `tail -f logs/php_errors.log`
- Enable debug mode: `define('APP_DEBUG', true);`
- Check PHP version: `php -v`
- Check memory limit: `php -r "echo ini_get('memory_limit');"`

#### 3. Slow Performance
```
Issue: System running slowly
```
**Solution:**
- Check CPU/Memory: `top` command
- Optimize database: Run OPTIMIZE TABLE
- Clear cache: Settings → Maintenance → Clear Cache
- Check query logs for slow queries
- Increase PHP memory_limit or execution_time

#### 4. File Upload Issues
```
Error: File upload failed
```
**Solution:**
- Check folder permissions: `chmod 755 public/uploads`
- Check upload size limits in php.ini
- Check disk space available
- Check file type is allowed

#### 5. Email Not Sending
```
Error: Failed to send email
```
**Solution:**
- Check SMTP credentials: Settings → Email Configuration
- Test email: Click "Send Test Email"
- Check firewall allows port 587/465
- Check email logs: `tail -f logs/mail.log`
- Verify sender email is authorized

### Debug Mode
```php
// Enable debug in config/config.php
define('APP_DEBUG', true);
define('APP_ENV', 'development');

// Disable in production
define('APP_DEBUG', false);
define('APP_ENV', 'production');
```

### Log Files
```
Location: /logs/
- php_errors.log: PHP errors
- mail.log: Email sending log
- debug.log: Debug information
- error.log: General errors
```

### Health Check Script
```php
<?php
// public/health-check.php
$checks = [];

// Database
try {
    $db = Database::getInstance();
    $checks['database'] = 'OK';
} catch (Exception $e) {
    $checks['database'] = 'FAIL: ' . $e->getMessage();
}

// Filesystem
$checks['uploads_writable'] = is_writable('public/uploads') ? 'OK' : 'FAIL';
$checks['logs_writable'] = is_writable('logs') ? 'OK' : 'FAIL';

// PHP
$checks['php_version'] = phpversion();
$checks['memory_limit'] = ini_get('memory_limit');

header('Content-Type: application/json');
echo json_encode($checks, JSON_PRETTY_PRINT);
?>
```

---

## 9. Maintenance Tasks

### Daily Tasks
- [ ] Check system health
- [ ] Review error logs
- [ ] Verify backups completed
- [ ] Check database size
- [ ] Monitor active users

### Weekly Tasks
- [ ] Security audit
- [ ] Review access logs
- [ ] Check disk space
- [ ] Verify backups restored successfully
- [ ] Review user activity

### Monthly Tasks
- [ ] Database optimization
- [ ] Performance analysis
- [ ] Security patching
- [ ] User permissions audit
- [ ] Capacity planning

### Quarterly Tasks
- [ ] Full system audit
- [ ] Software updates
- [ ] Security penetration test
- [ ] Disaster recovery drill
- [ ] Documentation update

### Annual Tasks
- [ ] Complete system review
- [ ] License renewal
- [ ] Major version upgrade
- [ ] Architecture review
- [ ] Team training

---

## 10. Emergency Procedures

### System Down
1. Check MySQL status: `sudo service mysql status`
2. Check web server: `sudo service apache2 status`
3. Check error logs: `tail -f logs/php_errors.log`
4. Restart services: `sudo service apache2 restart`
5. Notify users
6. Investigate root cause

### Data Corruption
1. Stop all services
2. Create fresh backup
3. Run database repair: `mysqlcheck --repair`
4. Verify data integrity
5. Restore from known good backup if needed

### Security Breach
1. **Immediate**:
   - Isolate affected system
   - Reset all admin passwords
   - Review audit logs
   - Check for unauthorized access

2. **Short-term**:
   - Patch vulnerabilities
   - Update firewall rules
   - Force password reset for all users
   - Enable 2FA

3. **Long-term**:
   - Security audit
   - Implement additional controls
   - Staff training
   - Documentation update

### Disk Space Full
```bash
# Check disk usage
df -h

# Find large files/folders
du -sh /*
du -sh /var/www/html/*

# Clean up
# - Delete old backups
# - Clear application cache
# - Archive old logs
# - Remove temporary files
```

### Database Corruption
```bash
# Check database integrity
mysqlcheck -u root -p ois_system

# Repair if needed
mysqlcheck -u root -p --repair ois_system

# Restore from backup if repair fails
mysql -u root -p ois_system < backup_file.sql
```

### Rollback Procedure
```bash
# If update causes issues:
1. Stop application
2. Restore code from previous version (Git)
3. Restore database from backup
4. Restart application
5. Notify users
6. Investigate issue
```

---

## Contact & Support

- **Developer**: Your Team
- **Support Email**: admin@organization.com
- **Emergency**: +66-XXX-XXXX-XXX
- **Documentation**: /docs/
- **Log Files**: /logs/

---

**Last Updated**: 2026-07-03
**Version**: 1.0.0
**Critical**: Read emergency procedures before going live
