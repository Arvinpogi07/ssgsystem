# OMSC SSG Platform - Installation Guide

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache or Nginx web server
- Composer (optional, for future enhancements)

## Installation Steps

### 1. Clone or Download the Repository

If you have Git installed:
```bash
git clone <repository-url>
```

Or download the ZIP file and extract it to your web server directory.

### 2. Database Setup

1. Create a MySQL database named `ssgsystem`:
   ```sql
   CREATE DATABASE ssgsystem;
   ```

2. Import the database schema:
   ```bash
   mysql -u root -p ssgsystem < database_schema.sql
   ```

   Or import using phpMyAdmin:
   - Open phpMyAdmin
   - Select the `ssgsystem` database
   - Click on the "Import" tab
   - Choose the `database_schema.sql` file
   - Click "Go"

### 3. Configure Database Connection

1. Open `includes/db_connect.php`
2. Update the database credentials if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'ssgsystem');
   ```

### 4. Web Server Configuration

#### For XAMPP/WAMP:

1. Copy the project folder to your web server directory:
   - XAMPP: `C:\xampp\htdocs\`
   - WAMP: `C:\wamp64\www\`

2. Start Apache and MySQL services

#### For Linux/Apache:

1. Copy the project to `/var/www/html/`:
   ```bash
   sudo cp -r ssgsystem /var/www/html/
   ```

2. Set proper permissions:
   ```bash
   sudo chown -R www-data:www-data /var/www/html/ssgsystem
   sudo chmod -R 755 /var/www/html/ssgsystem
   ```

### 5. Create Uploads Directory

Create the uploads directory for document storage:
```bash
mkdir uploads
chmod 755 uploads
```

### 6. Test the Installation

1. Open your web browser
2. Navigate to `http://localhost/ssgsystem/`
3. You should be redirected to the login page

## Default User Accounts

The database comes with sample users for testing:

| Username | Password | Role | Description |
|----------|----------|------|-------------|
| admin | password | admin | Federation Admin / MIS Officer |
| sas_coordinator | password | sas | SAS Coordinator |
| campus_director | password | campus_director | Campus Director |
| adviser | password | adviser | Adviser |
| co_adviser | password | co_adviser | Co-Adviser |
| ssg_officer | password | ssg | Campus SSG Officers |
| student | password | student | Students |

## Folder Structure

```
ssgsystem/
├── assets/
│   ├── css/
│   ├── js/
│   └── img/
├── includes/
├── modules/
│   ├── admin/
│   ├── sas/
│   ├── campus_director/
│   ├── adviser/
│   ├── ssg/
│   └── student/
├── uploads/
├── database_schema.sql
├── index.php
├── login.php
└── logout.php
```

## Troubleshooting

### Common Issues:

1. **Database Connection Error**
   - Check database credentials in `includes/db_connect.php`
   - Ensure MySQL service is running
   - Verify database exists and is accessible

2. **Permission Denied**
   - Ensure web server has read/write permissions on the project directory
   - Check permissions on the `uploads/` directory

3. **404 Errors**
   - Verify the project is in the correct web server directory
   - Check .htaccess configuration if using Apache

4. **File Upload Issues**
   - Check PHP upload limits in php.ini
   - Ensure `uploads/` directory exists and has write permissions

### Increasing Upload Limits (if needed):

In `php.ini`:
```ini
upload_max_filesize = 10M
post_max_size = 10M
```

## Customization

### Adding New Features:

1. Create new PHP files in the appropriate module directory
2. Follow the existing header/footer pattern for consistency
3. Use the authentication functions in `includes/auth.php` to control access

### Modifying the Database:

1. Always backup the database before making changes
2. Update `database_schema.sql` with any new tables or columns
3. Update relevant PHP files to work with new database structure

## Security Considerations

1. Change default passwords immediately after installation
2. Use strong, unique passwords for all accounts
3. Regularly update the application and dependencies
4. Implement HTTPS for production environments
5. Regularly backup the database

## Support

For issues, questions, or contributions, please contact the development team or create an issue in the repository.