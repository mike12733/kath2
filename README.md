# LNHS Documents Request Portal

A comprehensive web-based document request management system for Laguna National High School, built with PHP and MySQL.

## System Overview

The LNHS Documents Request Portal allows students and alumni to request various school documents online, eliminating the need to physically visit the school. Administrators can manage and process these requests efficiently through a dedicated admin dashboard.

## Features

### For Students and Alumni:
- **User Authentication**: Secure login system for students and alumni
- **Document Request Form**: Easy-to-use form to request various school documents
- **Request Tracking**: View the status of all submitted requests
- **Notifications**: Real-time updates on request status changes
- **Document Download**: Download completed documents
- **Request History**: View and filter past requests

### For Administrators:
- **Admin Dashboard**: Comprehensive overview of all document requests
- **Request Management**: Approve, reject, or process document requests
- **Document Generation**: Generate and print official documents
- **User Management**: Manage student and alumni accounts
- **Statistics**: View request statistics and analytics
- **Notification System**: Send updates to users about their requests

### Document Types Available:
- Transcript of Records
- Certificate of Enrollment
- Certificate of Graduation
- Certificate of Good Moral Character
- Certificate of Transfer
- Diploma Copy
- Certificate of Completion
- Certificate of Attendance

## Installation Instructions

### Prerequisites
- XAMPP (Apache + MySQL + PHP)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web browser

### Step 1: Setup XAMPP
1. Download and install XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Start Apache and MySQL services from XAMPP Control Panel

### Step 2: Database Setup
1. Open phpMyAdmin in your browser: `http://localhost/phpmyadmin`
2. Create a new database named `lnhs_documents_portal`
3. Import the database structure by running the SQL commands from `database.sql`

### Step 3: File Setup
1. Copy all project files to your XAMPP htdocs folder:
   ```
   C:\xampp\htdocs\lnhs-portal\
   ```
2. Ensure the following directory structure:
   ```
   lnhs-portal/
   ├── config/
   │   └── database.php
   ├── admin/
   │   ├── dashboard.php
   │   ├── get_request_details.php
   │   └── generate_document.php
   ├── user/
   │   ├── dashboard.php
   │   ├── request_document.php
   │   ├── my_requests.php
   │   ├── notifications.php
   │   ├── get_request_details.php
   │   └── download_document.php
   ├── index.php
   ├── logout.php
   ├── database.sql
   └── README.md
   ```

### Step 4: Configuration
1. Open `config/database.php`
2. Verify the database connection settings:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'lnhs_documents_portal');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

### Step 5: Access the System
1. Open your web browser
2. Navigate to: `http://localhost/lnhs-portal/`
3. Use the demo accounts to test the system:

#### Demo Accounts:
- **Admin**: 
  - Username: `admin`
  - Password: `password`
- **Student**: 
  - Username: `student1`
  - Password: `password`
- **Alumni**: 
  - Username: `alumni1`
  - Password: `password`

## System Workflow

### For Users (Students/Alumni):
1. **Login** to the system using their credentials
2. **Submit Request** by selecting document type, specifying purpose, and quantity
3. **Track Progress** through the dashboard and notifications
4. **Download Documents** once completed

### For Administrators:
1. **Login** to admin dashboard
2. **Review Requests** in the main table
3. **Process Requests** by updating status (approve → process → complete)
4. **Generate Documents** for completed requests
5. **Send Notifications** to users about status updates

## Security Features

- **Session Management**: Secure user sessions with automatic logout
- **SQL Injection Prevention**: Prepared statements for all database queries
- **XSS Protection**: HTML escaping for all user inputs
- **Access Control**: Role-based access to different system areas
- **Password Hashing**: Secure password storage using PHP's password_hash()

## File Structure

```
lnhs-portal/
├── config/                 # Configuration files
│   └── database.php       # Database connection settings
├── admin/                 # Admin-specific files
│   ├── dashboard.php      # Admin main dashboard
│   ├── get_request_details.php  # AJAX handler for request details
│   └── generate_document.php    # Document generation and printing
├── user/                  # User-specific files
│   ├── dashboard.php      # User main dashboard
│   ├── request_document.php     # New document request form
│   ├── my_requests.php    # User's request history
│   ├── notifications.php  # User notifications
│   ├── get_request_details.php  # AJAX handler for user request details
│   └── download_document.php    # Document download for users
├── index.php              # Main login page
├── logout.php             # Logout functionality
├── database.sql           # Database structure and sample data
└── README.md              # This file
```

## Customization

### Adding New Document Types:
1. Add new record to `document_types` table
2. Update the document generation template in `generate_document.php`

### Modifying User Interface:
- All styling uses Bootstrap 5.3.0
- Custom CSS is included in each page
- Font Awesome 6.0.0 for icons

### Database Modifications:
- All tables use InnoDB engine for transaction support
- Foreign key constraints ensure data integrity
- Timestamps are automatically managed

## Troubleshooting

### Common Issues:

1. **Database Connection Error**:
   - Verify XAMPP is running
   - Check database credentials in `config/database.php`
   - Ensure database exists in phpMyAdmin

2. **Permission Errors**:
   - Ensure web server has read/write permissions to the project folder
   - Check file permissions on Linux/Mac systems

3. **Session Issues**:
   - Clear browser cookies and cache
   - Restart Apache service

4. **Document Generation Not Working**:
   - Ensure browser allows pop-ups
   - Check if JavaScript is enabled

## Support

For technical support or questions about the system:
- Check the troubleshooting section above
- Review the database structure in `database.sql`
- Ensure all files are properly uploaded to the web server

## License

This project is developed for Laguna National High School. Please contact the school administration for usage permissions.

---

**Developed for Laguna National High School**  
*Document Request Management System*