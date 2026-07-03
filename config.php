<?php
$host = 'localhost';
$user = 'root'; 
$pass = '';
$dbname = 'hospital_db';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch (PDOException $e) {
    die("Грешка при свързване! Моля, първо отворете началната страница (index.php), за да се генерира базата данни. Детайли: " . $e->getMessage());
}
?>
