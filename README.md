# Student Desk

A PHP and MySQL student management system with administrator and teacher accounts. The interface uses Bootstrap 5.3.9 from the official jsDelivr CDN.

## Which app and SQL to use

This outer Student Desk app is the administrator/teacher edition. Its schema.sql creates student_management. The separate StudentManagementSystem subfolder is the full student/teacher/admin portal and uses its own schema.sql to create student_management_portal. Import only the schema.sql beside the app you are running.

## Requirements

- PHP 8.1 or newer with PDO MySQL and mbstring enabled
- MySQL 8.0.16+ or a compatible MariaDB release with enforced CHECK constraints
- Apache (for the included .htaccess) or another PHP web server
- Internet access for Bootstrap CDN assets, unless you replace the CDN links with local files

## Setup

1. Copy this folder into your local web server directory, such as C:\xampp\htdocs\student-management.
2. Open config/database.php and enter your MySQL host, database, username, and password.
3. Import schema.sql with phpMyAdmin or the MySQL command line. The SQL creates the student_management database and its tables.
4. Open http://localhost/student-management/install.php in a browser and create the first administrator account. The installer locks itself as soon as the first account exists.
5. Sign in at http://localhost/student-management/login.php.
6. Go to Teachers as the administrator to create teacher logins.

## Roles

- Administrator: view the dashboard, add/edit/delete students, create or deactivate teacher accounts, record attendance, and view attendance reports.
- Teacher: view the dashboard, record attendance for active students, and view attendance reports.

Both account types can change their own password from the Password link in the top bar.

## Database connection

Only config/database.php contains the connection settings. The system uses PDO prepared statements for database operations. Do not publish real database credentials.

## Notes

- Passwords are stored with PHP password_hash() and checked with password_verify().
- Student records and attendance are stored in MySQL and shared by users of the same database.
- Student deletion also removes that student's attendance rows through the database foreign key.
- Configure HTTPS, backups, and server access controls before exposing the application to the public internet.
