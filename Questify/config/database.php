<?php
declare(strict_types=1);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$dbHost = 'localhost'; $dbUser = 'root'; $dbPass = ''; $dbName = 'questify';
try { $mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName); $mysqli->set_charset('utf8mb4'); }
catch (mysqli_sql_exception $e) { http_response_code(503); exit('Questify cannot connect to MySQL. Import database/questify.sql and check config/database.php.'); }
