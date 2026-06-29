<?php
// config/database.php

$host = 'localhost';
$db   = 'harusi'; // Hakikisha jina hili linafanana na database yako ya phpMyAdmin
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // Tunatengeneza variable ya $pdo hapa rasmi!
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Pia tunatengeneza $conn kwa usalama wa mafaili yaliyopita
    $conn = $pdo; 
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}