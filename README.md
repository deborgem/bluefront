# Subscription-Based Marketplace

A professional e-commerce platform similar to MorphMarket.com, built with PHP, Bootstrap 5, and MySQL 5.7.44. Features subscription-based selling, secure authentication, and CIS Benchmark compliance.

## 🚀 Features

- **User Authentication & Authorization**
  - Secure registration and login with bcrypt password hashing
  - Account lockout after failed login attempts
  - Session management with CSRF protection
  - Role-based access (Admin, Seller, Buyer)

- **Subscription Management**
  - Multiple subscription tiers (Basic, Professional, Premium)
  - Listing limits based on subscription level
  - Featured listings for premium subscribers
  - Auto-renewal management

- **Product/Listing Management**
  - Create, edit, and delete listings
  - Image uploads with multiple photos
  - Category and subcategory organization
  - Search and filter capabilities
  - Featured listings

- **E-commerce Features**
  - Shopping cart functionality
  - Order processing
  - Payment integration ready
  - Order history and tracking

- **Communication**
  - Internal messaging system
  - User reviews and ratings
  - Seller profiles

- **Security Features (CIS Benchmark Compliant)**
  - Input validation and sanitization
  - SQL injection prevention (prepared statements)
  - XSS protection
  - CSRF protection
  - Rate limiting
  - Audit logging
  - Secure session handling
  - Password complexity requirements

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7.44
- Apache/Nginx web server
- mod_rewrite enabled (for Apache)
- OpenSSL PHP extension
- PDO PHP extension
- GD or Imagick PHP extension (for image handling)

## 🔧 Installation

### 1. Database Setup

1. Create a MySQL database:
```sql
CREATE DATABASE marketplace_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Import the database schema:
```bash
mysql -u root -p marketplace_db < database_setup.sql
```

3. Create the application database user:
```sql
CREATE USER 'marketplace_user'@'localhost' IDENTIFIED BY 'YourStrongPassword123!@#';
GRANT SELECT, INSERT, UPDATE, DELETE ON marketplace_db.* TO 'marketplace_user'@'localhost';
FLUSH PRIVILEGES;
```

### 2. Configure MySQL for CIS Compliance

Edit your MySQL configuration file (`my.cnf` or `my.ini`):

```ini
[mysqld]
# Security Settings
local_infile=0
symbolic-links=0
skip_name_resolve=1
bind-address=127.0.0.1

# Logging
log_bin=mysql-bin
expire_logs_days=7
sync_binlog=1
log_error=/var/log/mysql/error.log
slow_query_log=1
slow_query_log_file=/var/log/mysql/slow-query.log
long_query_time=2

# Security
secure_file_priv=/var/lib/mysql-files/
sql_mode=STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION,NO_AUTO_CREATE_USER
max_connections=150

# SSL/TLS (configure paths to your certificates)
# ssl-ca=/path/to/ca.pem
# ssl-cert=/path/to/server-cert.pem
# ssl-key=/path/to/server-key.pem
```

Restart MySQL after making changes:
```bash
sudo systemctl restart mysql
```

### 3. Application Configuration

1. Copy the application files to your web server directory
2. Edit `config/config.php`:
   - Update `SITE_URL` to match your domain
   - Generate new `CSRF_SECRET` key
   - Configure SMTP settings for email

3. Edit `config/database.php`:
   - Update database credentials
   - Configure SSL certificates if using encrypted connections

4. Set proper file permissions:
```bash
chmod 755 /path/to/marketplace
chmod 644 *.php
chmod 755 uploads/
chmod 755 logs/
```

5. Create necessary directories:
```bash
mkdir uploads
mkdir logs
chmod 755 uploads logs
```

### 4. Apache Configuration (Optional)

Create an `.htaccess` file in the root directory:

```apache
# Disable directory browsing
Options -Indexes

# Enable rewrite engine
RewriteEngine On

# Force HTTPS (uncomment for production)
# RewriteCond %{HTTPS} off
# RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Security Headers
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "DENY"
    Header set X-XSS-Protection "1; mode=block"
    Header set Referrer-Policy "strict-origin-when-cross-origin"
</IfModule>

# Protect sensitive files
<FilesMatch "(^#.*#|\.(bak|conf|dist|fla|in[ci]|log|psd|sh|sql|sw[op])|~)$">
    Require all denied
</FilesMatch>
```

### 5. Initial Setup

1. Access your application in a web browser: `http://yourdomain.com`

2. Default admin credentials (CHANGE IMMEDIATELY):
   - Username: `admin`
   - Password: `Admin123!@#`

3. Login and navigate to Profile Settings to change the admin password

4. Configure subscription plans in the admin panel

## 📁 Directory Structure

```
subscription-marketplace/
├── admin/              # Admin panel files
├── assets/            
│   ├── css/           # Stylesheets
│   └── js/            # JavaScript files
├── config/            # Configuration files
│   ├── config.php     # Application config
│   └── database.php   # Database connection
├── includes/          # Shared PHP includes
│   ├── header.php     # Header template
│   ├── footer.php     # Footer template
│   ├── security.php   # Security functions
│   └── functions.php  # Helper functions
├── uploads/           # User uploaded files
├── logs/              # Application logs
├── database_setup.sql # Database schema
├── index.php          # Homepage
├── login.php          # Login page
├── register.php       # Registration page
├── browse.php         # Product browsing
├── product.php        # Product details
├── cart.php           # Shopping cart
├── dashboard.php      # User dashboard
└── README.md          # This file
```

## 🔐 Security Considerations

### CIS MySQL 5.7 Benchmark Compliance

This application implements the following CIS controls:

1. **Access Control**
   - Dedicated least-privileged database user
   - Strong password policy enforced
   - Account lockout after failed attempts

2. **Network Security**
   - Local database connections only (by default)
   - SSL/TLS support for encrypted connections
   - Firewall rules recommended

3. **Audit and Logging**
   - Binary logging enabled
   - Error logging configured
   - Slow query log enabled
   - Application audit log for user actions

4. **Authentication**
   - Password validation plugin
   - Strong password requirements (14+ chars, mixed case, numbers, special chars)
   - Prepared statements for SQL injection prevention

5. **Data Protection**
   - Secure file privileges
   - Symbolic links disabled
   - Local file loading disabled

### Additional Security Measures

- CSRF tokens on all forms
- XSS protection through input sanitization
- Session hijacking prevention
- Rate limiting on sensitive operations
- Security headers implemented
- Audit logging for security events

## 🛠️ Configuration Options

### Password Requirements
Edit in `config/config.php`:
```php
define('PASSWORD_MIN_LENGTH', 14);
define('PASSWORD_REQUIRE_UPPERCASE', true);
define('PASSWORD_REQUIRE_LOWERCASE', true);
define('PASSWORD_REQUIRE_NUMBER', true);
define('PASSWORD_REQUIRE_SPECIAL', true);
```

### Account Lockout
Edit in `config/config.php`:
```php
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 900); // 15 minutes
```

### Session Settings
Edit in `config/config.php`:
```php
ini_set('session.gc_maxlifetime', 3600); // 1 hour
ini_set('session.cookie_secure', 1); // HTTPS only
```

## 📧 Email Configuration

Configure SMTP settings in `config/config.php` for:
- Registration confirmation emails
- Password reset emails
- Order notifications
- Subscription renewal reminders

## 🚀 Production Deployment Checklist

- [ ] Change all default passwords
- [ ] Generate new CSRF secret key
- [ ] Configure SMTP for email
- [ ] Enable HTTPS and force SSL
- [ ] Set `display_errors` to `0`
- [ ] Configure database backups
- [ ] Set up log rotation
- [ ] Configure firewall rules
- [ ] Enable MySQL SSL connections
- [ ] Review and restrict file permissions
- [ ] Set up monitoring and alerts
- [ ] Configure CDN for static assets (optional)
- [ ] Enable caching (Redis/Memcached)
- [ ] Set up regular security updates

## 🧪 Testing

1. **Test User Registration**
   - Register with weak password (should fail)
   - Register with strong password (should succeed)
   - Try duplicate username/email (should fail)

2. **Test Login Security**
   - Attempt 6 failed logins (account should lock)
   - Wait for lockout duration and retry

3. **Test Subscription Features**
   - Create listings as free user (should be limited)
   - Subscribe to a plan and create more listings
   - Test listing limits

4. **Test Admin Panel**
   - Access admin panel as regular user (should deny)
   - Access as admin user (should allow)

## 📝 Default Subscription Plans

The system includes three default plans:

1. **Basic** - $9.99/month
   - 10 listings
   - Standard support

2. **Professional** - $29.99/month
   - 50 listings
   - 5 featured listings
   - Priority support

3. **Premium** - $79.99/month
   - 999 listings
   - 20 featured listings
   - Priority support

Modify plans in the admin panel or directly in the database.

## 🔄 Maintenance

### Database Backup
```bash
mysqldump -u root -p marketplace_db > backup_$(date +%Y%m%d).sql
```

### Log Rotation
Set up logrotate for application logs:
```bash
/path/to/marketplace/logs/*.log {
    daily
    rotate 7
    compress
    delaycompress
    notifempty
    create 640 www-data www-data
}
```

### Cleanup Old Sessions
Add to crontab:
```bash
0 2 * * * php /path/to/marketplace/cleanup_sessions.php
```

## 📞 Support

For issues or questions:
1. Check the logs in `logs/error.log`
2. Review database error logs
3. Check PHP error logs
4. Verify file permissions

## 📄 License

This project is provided as-is for educational and commercial use.

## ⚠️ Important Notes

1. **CHANGE DEFAULT CREDENTIALS** immediately after installation
2. **BACKUP DATABASE** regularly
3. **KEEP PHP AND MYSQL UPDATED** for security patches
4. **MONITOR LOGS** for suspicious activity
5. **TEST THOROUGHLY** before production deployment
6. **USE HTTPS** in production
7. **CONFIGURE FIREWALL** to restrict database access

## 🔍 Troubleshooting

### Database Connection Errors
- Verify database credentials in `config/database.php`
- Check MySQL is running: `systemctl status mysql`
- Verify user permissions

### Permission Denied Errors
```bash
sudo chown -R www-data:www-data /path/to/marketplace
sudo chmod -R 755 /path/to/marketplace
sudo chmod -R 775 uploads logs
```

### Session Errors
- Check PHP session directory permissions
- Verify session settings in `php.ini`
- Check `session.save_path`

### Image Upload Errors
- Verify `upload_max_filesize` and `post_max_size` in `php.ini`
- Check uploads directory permissions
- Verify GD extension is enabled: `php -m | grep -i gd`

---

**Built with security and scalability in mind** 🔒
