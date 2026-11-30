<?php

// Database configuration

$host = '127.0.0.1';
$port = '3306';
$dbname = 'resume_db';

$username = 'root';
$password = '';

// Database connection string
$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

try {

    // Create PDO connection
    $pdo = new PDO($dsn, $username, $password);

    // Configure PDO error handling
    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Fetch results as associative arrays
    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

    // Disable emulated prepared statements
    $pdo->setAttribute(
        PDO::ATTR_EMULATE_PREPARES,
        false
    );

} catch (PDOException $e) {

    // Log the detailed error privately
    error_log($e->getMessage());

    // Display a generic message
    die('Database connection failed.');

}

?>