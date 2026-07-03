<?php
$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo_setup = new PDO("mysql:host=$host", $user, $pass);
    $pdo_setup->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Създаване на базата данни
    $pdo_setup->exec("CREATE DATABASE IF NOT EXISTS hospital_db CHARACTER SET utf8 COLLATE  utf8_general_ci");
    $pdo_setup->exec("USE hospital_db");

    // Създаване на таблица Пациенти
    $pdo_setup->exec("CREATE TABLE IF NOT EXISTS patients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        egn VARCHAR(10) UNIQUE NOT NULL
    )");

    // Създаване на таблица Лекари
    $pdo_setup->exec("CREATE TABLE IF NOT EXISTS doctors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        specialty VARCHAR(100) NOT NULL,
        phone VARCHAR(20) NOT NULL
    )");

    // Създаване на таблица Лечения
    $pdo_setup->exec("CREATE TABLE IF NOT EXISTS treatments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NOT NULL,
        doctor_id INT NOT NULL,
        treatment_date DATE NOT NULL,
        duration INT NOT NULL,
        diagnosis VARCHAR(255) NOT NULL,
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
        FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
    )");

} catch (PDOException $e) {
    die("Грешка при инсталация на базата данни: " . $e->getMessage());
}
?>
