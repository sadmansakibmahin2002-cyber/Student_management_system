<?php
/* Set these values for your MySQL or MariaDB server. */
$dbHost = '127.0.0.1';
$dbName = 'student_management_portal'; // Must match this folder's schema.sql.
$dbUser = 'root';
$dbPassword = '';

$dsn = 'mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=utf8mb4';
return new PDO($dsn, $dbUser, $dbPassword, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);