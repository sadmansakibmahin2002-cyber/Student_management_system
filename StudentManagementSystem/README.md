# Student Management System

A role-based PHP and MySQL school portal for administrators, teachers, and students. The interface uses Bootstrap 5.3.9 from the official jsDelivr CDN.

## Database for this portal

This folder is the full student/teacher/admin portal. Its schema.sql creates student_management_portal. The parent folder's schema.sql belongs to a separate administrator/teacher app; do not use that SQL for this portal.

## Requirements

- PHP 8.1+ with PDO MySQL and mbstring enabled
- MySQL 8.0.16+ or a compatible MariaDB release with enforced CHECK constraints
- Apache/XAMPP or another PHP web server
- Internet access for Bootstrap CDN files unless you host Bootstrap locally

## Install

1. Put the StudentManagementSystem folder inside your web server directory, such as C:\xampp\htdocs.
2. Edit config/database.php and set your MySQL host, database name, username, and password.
3. Import schema.sql in phpMyAdmin or with the MySQL command line. It creates the student_management_portal database and required tables.
4. Visit http://localhost/StudentManagementSystem/install.php and create the first administrator account.
5. Sign in at http://localhost/StudentManagementSystem/login.php.

## Recommended first setup

1. As administrator, create teacher logins under Teachers.
2. Add student records under Students. Each student needs a portal username and an initial password.
3. Add each class's weekly subjects, times, rooms, and assigned teachers under Class routine.
4. Enter exam results under Manage marks.

Give each teacher or student their username and initial password privately. Users can change their passwords after signing in.

## Role access

- Administrator: manage student records and student logins, create/deactivate teachers, build class routines, enter/edit/delete marks, record attendance, and view school attendance reports.
- Teacher: log in, view assigned weekly lessons, take attendance only for their assigned class on its scheduled day, and view attendance reports for assigned lessons.
- Student: log in, view their profile and guardian details, see marks and attendance totals/history, and view their class routine.

Student accounts are linked to student records. Mark and attendance pages only show the signed-in student's own records. Deactivating a student record disables that student's login. Deleting a student also deletes their portal account, marks, and attendance history.

## Database connection

Database credentials belong in config/database.php. This app uses PDO prepared statements, password hashing, session checks, and CSRF tokens. Keep credentials private and configure HTTPS, backups, and server access rules before public deployment.