<?php
$host = "localhost";
$dbname = "library_lending";
$username = "root";
$password = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password

    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch (PDOException $e) {
    http_response_code(500);
    exit("database connection failed");
}

define('SITE_NAME', 'Library Lending System');
define('BASE_URL', '/Library/Php');  
?>