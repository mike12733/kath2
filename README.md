# LNHS Documents Request Portal

A web-based document request system for Lyceum of the Northern Highlands School (LNHS) that allows students and alumni to request official documents online without visiting the school physically.

## Features

### 🔐 Authentication System
- **Admin Login**: Separate admin access with full system management
- **User Registration**: Students and alumni can create accounts
- **Session Management**: Secure login sessions with role-based access

### 👨‍💼 Admin Dashboard
- **Request Management**: View, approve, reject, and process document requests
- **Real-time Statistics**: Track total, pending, processing, and completed requests
- **User Notifications**: Send updates to users about their request status
- **PDF Generation**: Generate and print official documents
- **Document Status Tracking**: Update request status with admin notes

### 👥 User Dashboard (Students/Alumni)
- **Document Request Form**: Easy-to-use interface for requesting documents
- **Request History**: View all past and current requests with status tracking
- **Real-time Notifications**: Get updates when request status changes
- **Profile Management**: Update personal information and password
- **Document Download**: Download completed documents as PDF

### 📋 Document Types Supported
- Transcript of Records
- Certificate of Enrollment
- Certificate of Good Moral Character
- Diploma
- Certificate of Graduation
- Form 137
- Certificate of Transfer Credential
- Honorable Dismissal

### 🎨 User Interface
- **Responsive Design**: Works on desktop, tablet, and mobile devices
- **Bootstrap 5**: Modern and clean UI components
- **Font Awesome Icons**: Professional icons throughout the system
- **Gradient Themes**: Beautiful color schemes
- **Interactive Elements**: Hover effects and smooth transitions

## Installation Guide

### Prerequisites
- **XAMPP** (Apache, MySQL, PHP 7.4+)
- **Web Browser** (Chrome, Firefox, Safari, Edge)
- **phpMyAdmin** (included with XAMPP)

### Step 1: Download and Setup XAMPP
1. Download XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Install XAMPP and start Apache and MySQL services
3. Open phpMyAdmin by visiting `http://localhost/phpmyadmin`

### Step 2: Create Database
1. In phpMyAdmin, create a new database named `lnhs_portal`
2. Import the database structure by running the SQL file:
   - Click on the `lnhs_portal` database
   - Go to the "Import" tab
   - Choose the `database.sql` file from the project
   - Click "Go" to execute

### Step 3: Install the Application
1. Copy all project files to your XAMPP htdocs directory:
   ```
   C:\xampp\htdocs\lnhs_portal\
   ```
2. Ensure the folder structure looks like this:
   ```
   lnhs_portal/
   ├── admin/
   │   ├── dashboard.php
   │   └── generate_pdf.php
   ├── config/
   │   ├── database.php
   │   └── session.php
   ├── user/
   │   ├── dashboard.php
   │   ├── request.php
   │   ├── history.php
   │   └── profile.php
   ├── database.sql
   ├── index.php
   ├── login.php
   ├── register.php
   ├── logout.php
   └── README.md
   ```

### Step 4: Configure Database Connection
1. Open `config/database.php`
2. Verify the database settings:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'lnhs_portal');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // Default XAMPP password is empty
   ```

### Step 5: Access the Application
1. Open your web browser
2. Navigate to: `http://localhost/lnhs_portal`
3. You will be redirected to the login page

## Default Login Credentials

### Admin Account
- **Username**: `admin`
- **Password**: `admin123`

### Creating User Accounts
Users (students/alumni) can register by clicking "Register here" on the login page.

## System Usage

### For Students/Alumni:
1. **Register**: Create an account using the registration form
2. **Login**: Access your dashboard with your credentials
3. **Request Documents**: 
   - Click "New Request"
   - Select document type
   - Fill in purpose and additional notes
   - Submit request
4. **Track Status**: View request status in dashboard or history
5. **Download**: Download completed documents as PDF

### For Administrators:
1. **Login**: Use admin credentials to access admin panel
2. **Manage Requests**:
   - View all requests in the dashboard
   - Click the edit button to update status
   - Add admin notes for users
   - Mark requests as approved, processing, completed, or rejected
3. **Generate Documents**: Click PDF button for completed requests
4. **Monitor System**: View statistics and user activity

## Database Structure

### Tables:
- **users**: Store user accounts (admin, students, alumni)
- **document_types**: Available document types with pricing
- **document_requests**: All document requests with status tracking
- **notifications**: User notifications system

### Key Features:
- **Foreign Key Relationships**: Maintain data integrity
- **Indexed Fields**: Optimized for performance
- **Timestamps**: Track creation and modification times
- **Enum Status**: Controlled status values

## File Structure Explanation

```
├── admin/                  # Admin-only pages
│   ├── dashboard.php      # Admin dashboard with request management
│   └── generate_pdf.php   # PDF document generation
├── config/                # Configuration files
│   ├── database.php       # Database connection settings
│   └── session.php        # Session management functions
├── user/                  # User (student/alumni) pages
│   ├── dashboard.php      # User dashboard
│   ├── request.php        # New document request form
│   ├── history.php        # Request history with pagination
│   └── profile.php        # Profile management
├── database.sql           # Database structure and initial data
├── index.php             # Main entry point (redirects based on user type)
├── login.php             # Login page
├── register.php          # User registration page
├── logout.php            # Logout functionality
└── README.md             # This documentation file
```

## Security Features

- **Password Hashing**: All passwords are securely hashed using PHP's password_hash()
- **SQL Injection Protection**: Prepared statements used throughout
- **Session Security**: Proper session management and validation
- **Role-based Access**: Admin and user areas are properly separated
- **Input Validation**: All user inputs are validated and sanitized

## Troubleshooting

### Common Issues:

1. **Database Connection Error**:
   - Check if MySQL is running in XAMPP
   - Verify database credentials in `config/database.php`
   - Ensure database `lnhs_portal` exists

2. **Page Not Found**:
   - Check if files are in the correct htdocs directory
   - Verify Apache is running in XAMPP
   - Check file permissions

3. **Login Issues**:
   - Verify database was imported correctly
   - Check if default admin user exists
   - Clear browser cache and cookies

4. **PDF Generation Issues**:
   - Ensure request status is "completed"
   - Check browser popup blockers
   - Verify user has permission to access the request

## Customization

### Adding New Document Types:
1. Insert into `document_types` table via phpMyAdmin
2. The system will automatically include new types in the request form

### Changing Styling:
- CSS is embedded in each PHP file's `<style>` section
- Modify Bootstrap classes for quick theme changes
- Color schemes can be updated in the gradient backgrounds

### Modifying Email/Contact Information:
- Update school details in `admin/generate_pdf.php`
- Modify header information in admin and user dashboards

## Browser Compatibility

- ✅ Google Chrome (Recommended)
- ✅ Mozilla Firefox
- ✅ Microsoft Edge
- ✅ Safari
- ⚠️ Internet Explorer (Limited support)

## Mobile Responsiveness

The system is fully responsive and works on:
- 📱 Mobile phones (iOS/Android)
- 📱 Tablets (iPad/Android tablets)
- 💻 Laptops and desktops
- 🖥️ Large monitors

## Support

For technical support or questions about the system:
1. Check this README file first
2. Review the troubleshooting section
3. Verify all installation steps were followed correctly

## System Requirements

### Minimum:
- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or higher
- **Apache**: 2.4 or higher
- **RAM**: 512MB available
- **Storage**: 100MB free space

### Recommended:
- **PHP**: 8.0 or higher
- **MySQL**: 8.0 or higher
- **RAM**: 1GB available
- **Storage**: 500MB free space

---

© 2024 LNHS Documents Request Portal. Built with PHP, MySQL, and Bootstrap.