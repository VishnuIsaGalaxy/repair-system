# Organization Information System (OIS)

## ระบบสารสนเทศหน่วยงาน

A complete, professional Organization Information Management System built with PHP 8.2, MySQL, Bootstrap 5, and Tailwind CSS.

## Features / คุณสมบัติ

### Core Modules
- **Dashboard** - Modern analytics dashboard with widgets and charts
- **User Management** - Complete user administration system
- **Personnel Management** - Employee records with education and work history
- **Department Management** - Organization structure management
- **News & PR** - News management with categories and featured news
- **Document Management** - Document tracking and numbering system
- **Equipment Management** - Asset tracking with QR codes and barcodes
- **Vehicle Management** - Fleet management with booking system
- **Meeting Rooms** - Room booking and calendar
- **Events & Calendar** - Event management with attendees
- **Online Forms** - Dynamic form builder
- **Complaints System** - Issue tracking and resolution
- **Reports & Analytics** - Comprehensive reporting system
- **Website Frontend** - Public-facing website

### Security Features
✅ SQL Injection Prevention (Prepared Statements)
✅ XSS Protection (Output Escaping)
✅ CSRF Protection (Token Verification)
✅ Password Hashing (Bcrypt)
✅ Session Management
✅ Role-Based Access Control
✅ Input Validation
✅ Two-Factor Authentication (2FA)
✅ Audit Trail & Activity Logging
✅ Secure File Upload

### Technology Stack
- **Backend**: PHP 8.2
- **Database**: MySQL 8.0+
- **Frontend**: HTML5, CSS3, Bootstrap 5, Tailwind CSS
- **JavaScript**: jQuery, AJAX
- **Charts**: Chart.js
- **Data Tables**: DataTables with export
- **Notifications**: SweetAlert2
- **Email**: PHPMailer
- **PDF**: mPDF
- **Excel**: PhpSpreadsheet
- **Icons**: Font Awesome

## Installation / การติดตั้ง

### Requirements / ความต้องการ
- PHP 8.2 or higher
- MySQL 8.0 or higher
- Apache/Nginx Web Server
- Composer (optional)

### Step 1: Clone/Download Project
```bash
git clone <repository-url>
cd test
```

### Step 2: Create Database
```bash
# Using MySQL Command Line
mysql -u root -p < database/schema.sql

# Or using phpMyAdmin
# 1. Go to phpMyAdmin at http://localhost/phpmyadmin
# 2. Create new database: ois_system
# 3. Import database/schema.sql file
```

### Step 3: Configure Database
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'ois_system');
```

### Step 4: Configure Application
Edit `config/config.php`:
```php
define('APP_URL', 'http://localhost/test');
define('APP_ENV', 'development');
define('MAIL_USERNAME', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
```

### Step 5: Set Folder Permissions
```bash
# Linux/Mac
chmod 755 public/uploads
chmod 755 logs
chmod 755 tmp
chmod 644 config/database.php
```

### Step 6: Access Application
```
http://localhost/test/login.php
```

## Default Credentials / ข้อมูลเข้าสู่ระบบเริ่มต้น

**Username**: admin
**Password**: [See seed_admin_user.php to generate]

⚠️ **Important**: Change password immediately after first login!

## File Structure / โครงสร้างไฟล์

```
test/
├── app/
│   ├── controllers/      # Application controllers
│   ├── models/           # Database models
│   └── views/            # View templates
├── config/               # Configuration files
│   ├── config.php
│   └── database.php
├── core/                 # Core classes
│   ├── Autoloader.php
│   ├── Controller.php
│   ├── Database.php
│   └── Model.php
├── database/             # Database files
│   └── schema.sql
├── helpers/              # Helper functions
│   └── functions.php
├── libraries/            # Third-party libraries
│   ├── PHPMailer/
│   ├── mPDF/
│   └── PhpSpreadsheet/
├── logs/                 # Log files
├── public/               # Public assets
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── images/
│   │   └── fonts/
│   ├── api/              # API endpoints
│   └── uploads/          # User uploaded files
├── docs/                 # Documentation
├── bootstrap.php         # Application bootstrap
└── index.php             # Entry point
```

## API Endpoints / จุดปลายทาง API

### Authentication
- `POST /api/auth/login.php` - User login
- `POST /api/auth/logout.php` - User logout
- `POST /api/auth/register.php` - User registration
- `POST /api/auth/forgot-password.php` - Password reset request
- `POST /api/auth/reset-password.php` - Password reset

### Users
- `GET /api/users/list.php` - Get all users
- `GET /api/users/get.php?id=1` - Get user by ID
- `POST /api/users/create.php` - Create new user
- `POST /api/users/update.php` - Update user
- `POST /api/users/delete.php` - Delete user

### Personnel
- `GET /api/personnel/list.php` - Get all personnel
- `GET /api/personnel/get.php?id=1` - Get personnel by ID
- `POST /api/personnel/create.php` - Create personnel
- `POST /api/personnel/update.php` - Update personnel
- `POST /api/personnel/delete.php` - Delete personnel

### News
- `GET /api/news/list.php` - Get all news
- `GET /api/news/published.php` - Get published news
- `GET /api/news/get.php?id=1` - Get news by ID
- `POST /api/news/create.php` - Create news
- `POST /api/news/update.php` - Update news
- `POST /api/news/delete.php` - Delete news

## Usage Guide / คู่มือการใช้งาน

### Dashboard
The dashboard provides an overview of:
- Number of personnel
- Number of departments
- Latest news
- Pending documents
- System statistics
- Charts and analytics

### User Management
1. Go to Settings → Users
2. View, create, edit, or delete users
3. Assign roles and permissions
4. Upload user avatars
5. Export user list

### Personnel Management
1. Go to Personnel Module
2. Add new personnel with:
   - Personal information
   - Education history
   - Work experience
   - Training records
3. Upload personnel photos
4. Search and filter by department
5. Generate reports

### News Management
1. Go to News & PR
2. Create news articles
3. Add featured images
4. Set news categories
5. Publish or save as draft
6. Track view counts

### Document Management
1. Go to Document Management
2. Register incoming/outgoing documents
3. Track document status
4. Generate document numbers
5. Create QR codes and barcodes
6. Export documents

## Role-Based Access Control / การควบคุมการเข้าถึงตามบทบาท

### Admin (ผู้ดูแลระบบ)
- Full system access
- User management
- System configuration
- View all reports

### Director (ผู้บริหาร)
- View all modules
- Approve requests
- Generate reports
- Department management

### Manager (ผู้จัดการ)
- Department operations
- Staff management
- Document processing
- Report generation

### Officer (เจ้าหน้าที่)
- Data entry
- Document handling
- Report viewing
- Personnel management

### Staff (พนักงาน)
- View own profile
- Submit complaints
- View public news
- Access to limited features

### Guest (ผู้เยี่ยมชม)
- View public website
- Download public documents
- View news

## Backup & Restore / การสำรองและกู้คืนข้อมูล

### Automatic Backup
```php
// Daily automatic backup at midnight
// Backups stored in database/ folder
```

### Manual Backup
```bash
# Using MySQL
mysqldump -u root -p ois_system > backup_$(date +%Y%m%d_%H%M%S).sql

# Restore
mysql -u root -p ois_system < backup_file.sql
```

## Performance Optimization / การปรับปรุงประสิทธิภาพ

1. **Database Indexing**: All tables have proper indexes
2. **Caching**: Implement Redis caching
3. **Lazy Loading**: Images and scripts load on demand
4. **Pagination**: Large datasets are paginated
5. **Compression**: Gzip compression enabled
6. **CDN**: Use CDN for static assets

## Security Best Practices / แนวปฏิบัติด้านความปลอดภัยที่ดี

1. Always use HTTPS in production
2. Change default passwords immediately
3. Keep software updated
4. Regular security audits
5. Monitor activity logs
6. Regular backups
7. Disable debug mode in production
8. Use strong passwords
9. Implement 2FA for admin users
10. Regular security training

## Troubleshooting / แก้ไขปัญหา

### Database Connection Error
- Check DB_HOST, DB_USER, DB_PASS in config/database.php
- Ensure MySQL server is running
- Check database name exists

### Uploaded Files Not Visible
- Check folder permissions (chmod 755 public/uploads)
- Ensure APP_URL is correctly configured
- Check file upload size limits

### Login Issues
- Clear browser cookies and cache
- Check if user account is active
- Verify database connection
- Check password reset token expiration

## Support / การสนับสนุน

For issues and questions:
- Check documentation in `/docs` folder
- Review error logs in `/logs` folder
- Contact system administrator

## Version / เวอร์ชัน

**Current Version**: 1.0.0
**Last Updated**: 2026-07-03
**PHP Version**: 8.2+
**MySQL Version**: 8.0+

## License / ใบอนุญาต

This system is proprietary software.
All rights reserved.

## Changelog / บันทึกการเปลี่ยนแปลง

### v1.0.0 - 2026-07-03
- Initial release
- All core modules implemented
- Security features implemented
- Documentation completed

---

**Created by**: Senior Full Stack Developer & System Analyst
**Contact**: admin@organization.com
